<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RemoveScriptEditor;

use App\Models\Support\JournalModel;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Time\Contracts\ServerClock;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Scripts\Models\ScriptEditor;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Resolvers\ScriptEditorResolver;
use PhpOption\Option;

/**
 * Removes the owner's script editor of a profile at the position the owner saw; its agent is retired once the removal
 * is saved, which takes it out of its chat.
 */
final readonly class RemoveScriptEditorHandler extends ProfileCommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     * @param  ScriptEditorResolver<Option<ScriptEditor>>  $editor
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(ProfileResolver::WITH_KEY, 'profile')]
        private ProfileResolver $profile,

        #[Optional, Lock, Load('currentScriptEditorBinding')]
        #[Scoped(ScriptEditorResolver::EDITING_SCRIPT, 'profile.key', 'actor.id')]
        private ScriptEditorResolver $editor,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    public function handle(RemoveScriptEditorCommand $command): void
    {
        $profile = $this->profile->resolve();

        $binding = $this->boundEditorAt($profile, $command);

        $binding->remove($this->clock->now());
    }

    /**
     * The owner's current script editor binding of the profile, at the position the owner saw.
     *
     * @throws ProfileDraftRefused when the owner binds no editor there
     */
    private function boundEditorAt(Profile $profile, RemoveScriptEditorCommand $command): ScriptEditorBinding
    {
        $agent = $this->editor->resolve()->getOrElse(null);
        $binding = $agent?->currentScriptEditorBinding;

        if ($this->hasUnrelatedEditor($binding, $profile, $command)) {
            throw ProfileDraftRefused::scriptEditorNotBound();
        }

        return $binding;
    }

    /** @phpstan-assert-if-false =\Domain\Scripts\Models\ScriptEditorBinding $binding */
    private function hasUnrelatedEditor(
        JournalModel|null $binding,
        Profile $profile,
        RemoveScriptEditorCommand $command,
    ): bool {
        if (! $binding instanceof ScriptEditorBinding) {
            return true;
        }

        return $binding->id !== $command->position || $binding->profile_key !== $profile->key->key;
    }
}
