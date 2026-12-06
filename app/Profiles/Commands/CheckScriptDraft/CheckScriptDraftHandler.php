<?php

declare(strict_types=1);

namespace App\Profiles\Commands\CheckScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

final readonly class CheckScriptDraftHandler implements CommandHandler
{
    public function __construct(
        private ProfileDraftReader $drafts,
        #[Resolver]
        private ProfileDraftResolver $profileDraftResolver,
        #[Locked]
        private ProfileResolver $profileResolver,
    ) {}

    public function handle(CheckScriptDraftCommand $command): ProfileDraftData
    {
        $this->profileResolver->scriptsEditableBy($command->profile, $command->dispatchedBy())->resolve();
        $draft = $this->profileDraftResolver->forProfileOrNew($command->profile)->resolve();
        $draft->assertWorkingVersion($command->workingVersion);

        return $this->drafts->workingCopy($draft);
    }
}
