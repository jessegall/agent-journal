<?php

declare(strict_types=1);

namespace App\Profiles\Commands\CheckScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Models\ScriptEditorBinding;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class CheckScriptDraftHandler implements CommandHandler
{
    public function __construct(
        private ProfileDraftReader $drafts,
        #[Resolver]
        private ProfileDraftResolver $profileDraftResolver,
    ) {}

    public function handle(CheckScriptDraftCommand $command): ProfileDraftData
    {
        ScriptEditorBinding::assertAccessTo($command->profile, $command->dispatchedBy());
        $draft = $this->profileDraftResolver->forProfile($command->profile)->resolve();
        $draft->assertWorkingVersion($command->workingVersion);

        return $this->drafts->workingCopy($draft);
    }
}
