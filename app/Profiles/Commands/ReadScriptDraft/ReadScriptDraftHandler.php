<?php

declare(strict_types=1);

namespace App\Profiles\Commands\ReadScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Locked;

final readonly class ReadScriptDraftHandler implements CommandHandler
{
    public function __construct(
        private ProfileDraftReader $drafts,
        #[Locked]
        private ProfileResolver $profileResolver,
    ) {}

    public function handle(ReadScriptDraftCommand $command): ProfileDraftData
    {
        $this->profileResolver->scriptsEditableBy($command->profile, $command->dispatchedBy())->resolve();

        return $this->drafts->draft($command->profile);
    }
}
