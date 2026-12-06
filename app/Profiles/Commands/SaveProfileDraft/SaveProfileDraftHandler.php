<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileDraft;

use App\Actors\Enums\ActorAbility;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileDraftRevision;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\Scopes\AgentScriptEditorScope;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Scripts\Contracts\ScriptCompilation;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SaveProfileDraftHandler implements CommandHandler
{
    public function __construct(
        private ScriptCompilation $scripts,
        #[Resolver]
        private ScriptEditorBindingResolver $scriptEditorBindingResolver,
        #[Resolver]
        private ProfileDraftResolver $profileDraftResolver,
    ) {}

    public function handle(SaveProfileDraftCommand $command): int
    {
        ProfileDraft::createMissing([$command->profile->key]);
        $draft = $this->profileDraftResolver->lockedFor($command->profile)->resolve();
        $this->assertUnchanged($draft, $command);

        $author = $command->dispatchedBy();

        if (ActorAbility::EditsScriptsThroughBinding->isHeldBy($author)) {
            $version = $command->expectedWorkingVersion ?? throw ProfileDraftRefused::savePermissionExpired();
            $bound = new AgentScriptEditorScope($command->profile, $author);
            $binding = $this->scriptEditorBindingResolver->withScope($bound)->locked()->one()->resolve();
            $hasMessageReached = $this->scriptEditorBindingResolver->hasSaveMessageReached($binding)->resolve();
            $binding->consumeSave($version, $hasMessageReached);
        }

        $this->scripts->compile($command->source);

        $revision = ProfileDraftRevision::create($draft, $command->source, $author);
        $draft->keepRevision($revision);

        return $revision->revision;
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
