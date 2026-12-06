<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileDraft;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftRevision;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\Scopes\AgentScriptEditorScope;
use App\Resolvers\Profiles\Scopes\ProfileDraftScope;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Scripts\Contracts\ScriptCompilation;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;

// ----------[ Resolver Scopes ]----------

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

final readonly class SaveProfileDraftHandler implements CommandHandler
{
    /**
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ScriptEditorBindingResolver $binding,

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

        $author = $command->dispatchedBy();

        if (ActorAbility::EditsScriptsThroughBinding->isHeldBy($author)) {
            $this->consumeBoundSave($command, $author);
        }

        $this->scripts->compile($command->source);

        $revision = ProfileDraftRevision::create($draft, $command->source, $author);
        $draft->keepRevision($revision);

        return $revision->revision;
    }

    /**
     * An agent that edits through its editor binding spends the save its owner granted.
     *
     * @throws ProfileDraftRefused when the granted save has expired
     */
    private function consumeBoundSave(SaveProfileDraftCommand $command, ActorReference $author): void
    {
        $version = $command->expectedWorkingVersion ?? throw ProfileDraftRefused::savePermissionExpired();
        $bound = new AgentScriptEditorScope($command->profile, $author);
        $binding = $this->binding->withScope($bound)->locked()->one()->resolve();
        $hasMessageReached = $this->binding->hasSaveMessageReached($binding)->resolve();
        $binding->consumeSave($version, $hasMessageReached);
    }

    private function assertUnchanged(ProfileDraft $draft, SaveProfileDraftCommand $command): void
    {
        $saved = $draft->sourceAt($command->expectedRevision);
        $working = $draft->workingSource();

        if ($command->expectedWorkingVersion !== null) {
            $draft->assertWorkingVersion($command->expectedWorkingVersion);

            if ($command->source->toArray() !== $working->toArray()) {
                throw ProfileDraftRefused::changedText();
            }
        } elseif ($saved->toArray() !== $working->toArray()) {
            throw ProfileDraftRefused::changedText();
        }
    }
}
