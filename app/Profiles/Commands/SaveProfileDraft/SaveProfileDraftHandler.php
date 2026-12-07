<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileDraft;

use PhpOption\Option;
use App\Support\Resolver\Attributes\Optional;
use App\Resolvers\Agents\AgentResolver;
use App\Agents\Models\Agent;
use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ScriptEditorBinding;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\Scopes\ProfileDraftScope;
use App\Scripts\Contracts\ScriptCompilation;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

// ----------[ Scopes ]----------

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

final readonly class SaveProfileDraftHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Option<Agent>>  $agent
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('actor.id'), Optional, Lock, Load('currentScriptEditorBinding')]
        private AgentResolver $agent,

        #[Lock, Load('currentRevision')]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private ScriptCompilation $scripts,

    ) {}

    public function handle(SaveProfileDraftCommand $command): int
    {
        ProfileDraft::createForKeys([$command->profile->key]);

        $draft = $this->draft->resolve();

        $this->assertUnchanged($draft, $command);

        $author = $command->actor();

        if (ActorAbility::EditsScriptsThroughBinding->isHeldBy($author)) {
            $this->consumeBoundSave($command);
        }

        return $this->keepDraftRevision($draft, $command, $author);
    }

    /**
     * An agent that edits through its editor binding spends the save its owner granted.
     *
     * @throws ProfileDraftRefused when the granted save has expired
     */
    private function consumeBoundSave(SaveProfileDraftCommand $command): void
    {
        $version = $command->expectedWorkingVersion ?? throw ProfileDraftRefused::savePermissionExpired();
        $found = $this->agent->resolve();
        $bindings = $found->flatMap(static fn (Agent $agent) => Option::fromValue($agent->currentScriptEditorBinding));
        $matching = $bindings->filter(fn (ScriptEditorBinding $binding) => $binding->profile_key->equals($command->profile));
        $binding = $matching->getOrThrow(ProfileDraftRefused::scriptEditorNotBound());

        $binding->consumeSave($version);
    }

    private function assertUnchanged(ProfileDraft $draft, SaveProfileDraftCommand $command): void
    {
        $saved = $draft->sourceAt($command->expectedRevision);
        $working = $draft->workingSource();

        $expectedWorkingVersion = $command->expectedWorkingVersion;

        if ($expectedWorkingVersion !== null) {
            $draft->assertWorkingVersion($expectedWorkingVersion);

            if ($command->source->toArray() !== $working->toArray()) {
                throw ProfileDraftRefused::changedText();
            }
        } elseif ($saved->toArray() !== $working->toArray()) {
            throw ProfileDraftRefused::changedText();
        }
    }

    private function keepDraftRevision(
        ProfileDraft $draft,
        SaveProfileDraftCommand $command,
        ActorReference $author,
    ): int {
        $source = $command->source;
        $this->scripts->compile($source);

        $revision = $draft->createProfileDraftRevision($source, $author);
        $draft->keepRevision($revision);

        return $revision->revision;
    }
}
