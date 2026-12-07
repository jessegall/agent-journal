<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveProfileDraft;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Bus\Contracts\CommandHandler;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Scripts\Exceptions\ScriptEditorRefused;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftScope;
use Domain\Scripts\Resolvers\ScriptEditorBindingResolver;
use Domain\Scripts\Contracts\ScriptCompilation;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

#[Scoped(ScriptEditorBinding::class, new PredicateScope('boundTo', new Bind('profile.key'), new Bind('actor.id')))]

final readonly class SaveProfileDraftHandler implements CommandHandler
{
    /**
     * @param  ScriptEditorBindingResolver<ScriptEditorBinding>  $binding
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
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
        $this->binding->resolve()->consumeSave($version);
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
