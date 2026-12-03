<?php

declare(strict_types=1);

namespace App\Profiles\Commands\ReadScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;

final readonly class ReadScriptDraftHandler implements CommandHandler
{
    public function __construct(private ProfileDraftReader $drafts) {}

    public function handle(ReadScriptDraftCommand $command): ProfileDraftData
    {
        return $this->drafts->draft($command->profile);
    }
}
