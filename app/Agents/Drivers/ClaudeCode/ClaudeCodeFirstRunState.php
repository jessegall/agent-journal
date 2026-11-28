<?php

declare(strict_types=1);

namespace App\Agents\Drivers\ClaudeCode;

use App\Agents\Drivers\Contracts\PlanPart;
use App\Agents\Values\PlanStateFile;
use App\Values\DriverStart;
use App\Values\PlanAddition;

/**
 * A Claude Code start on its host has its first run answered before Claude Code runs: the host merges ClaudeFirstRun's
 * answers, the folder the process starts in trusted, into the account folder's state file, after an own terminal's
 * kept sign-in is in place, so no first-run screen shows and the file's other fields stay.
 */
final readonly class ClaudeCodeFirstRunState implements PlanPart
{
    public function __invoke(DriverStart $start): PlanAddition
    {
        $accountFolder = $start->account?->folder ?? '{folder:'.ClaudeCodeOwnTerminalHome::ACCOUNT_FOLDER.'}';

        return new PlanAddition(stateFiles: [new PlanStateFile(
            ClaudeFirstRun::stateFileIn($accountFolder),
            ClaudeFirstRun::answersFor(PlanStateFile::WORK_FOLDER),
        )]);
    }
}
