<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveProfileDraft;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Eloquent\JournalModel;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftScope;
use Domain\Scripts\Contracts\ScriptCompilation;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Exceptions\ScriptEditorRefused;
use Domain\Scripts\Models\ScriptEditorBinding;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class SaveProfileDraftHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('actor.id'), Lock, Load('currentScriptEditorBinding')]
        private AgentResolver $agent,

        #[Lock, Load('currentRevision')]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private ScriptCompilation $scripts,

    ) {}

    /**
     * @return Generator<int, OpenProfileDraftsCommand, mixed, int>
     */
    public function handle(SaveProfileDraftCommand $command): Generator
    {
        yield new OpenProfileDraftsCommand([$command->profile->key]);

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
     * @throws ScriptEditorRefused when the granted save has expired
     */
    private function consumeBoundSave(SaveProfileDraftCommand $command): void
    {
        $version = $command->expectedWorkingVersion ?? throw ScriptEditorRefused::savePermissionExpired();
        $binding = $this->agent->resolve()->currentScriptEditorBinding;

        if ($this->hasUnrelatedEditor($binding, $command)) {
            throw ScriptEditorRefused::notBound();
        }

        $binding->consumeSave($version);
    }

    private function assertUnchanged(ProfileDraft $draft, SaveProfileDraftCommand $command): void
    {
        $saved = $draft->sourceAt($command->expectedRevision);
        $working = $draft->workingSource();

        $expectedWorkingVersion = $command->expectedWorkingVersion;

        if ($expectedWorkingVersion !== null) {
            $draft->assertWorkingVersion($expectedWorkingVersion);

            if ($this->hasDifferentWorkingScript($command, $working)) {
                throw ProfileDraftRefused::changedText();
            }
        } elseif ($this->hasDifferentSavedScript($saved, $working)) {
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

    private function hasDifferentWorkingScript(
        SaveProfileDraftCommand $command,
        ScriptSource $working,
    ): bool {
        return $command->source->toArray() !== $working->toArray();
    }

    private function hasDifferentSavedScript(
        ScriptSource $saved,
        ScriptSource $working,
    ): bool {
        return $saved->toArray() !== $working->toArray();
    }

    /** @phpstan-assert-if-false =\Domain\Scripts\Models\ScriptEditorBinding $binding */
    private function hasUnrelatedEditor(
        JournalModel|null $binding,
        SaveProfileDraftCommand $command,
    ): bool {
        return ! $binding instanceof ScriptEditorBinding || $binding->source_key !== $command->profile->key;
    }
}
