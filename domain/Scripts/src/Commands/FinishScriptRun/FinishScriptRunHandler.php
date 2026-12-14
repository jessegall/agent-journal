<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\FinishScriptRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptRunRecord;

#[Handles(FinishScriptRunCommand::class)]
final readonly class FinishScriptRunHandler extends CommandHandler
{
    /**
     * Ends the run.
     */
    public function handle(FinishScriptRunCommand $command, Script $script): ScriptRunRecord
    {
        $run = $script->getRun($command->runId);

        $run->finish();

        return $run;
    }
}
