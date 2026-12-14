<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScriptRunRecord;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Data\CreateScriptRunRecordData;
use Domain\Scripts\Jobs\RunScriptBlock;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptRunRecord;
use Generator;

#[Handles(CreateScriptRunRecordCommand::class)]
final readonly class CreateScriptRunRecordHandler extends CommandHandler
{
    /**
     * Writes the run down and queues its block, which a run that already ran skips.
     *
     * @param  CreateScriptRunRecordCommand  $command
     * @param  Script  $script
     * @param  Actor  $actor
     * @param  CreateScriptRunRecordData  $data
     * @return Generator<int, RunScriptBlock, mixed, ScriptRunRecord>
     */
    public function handle(
        CreateScriptRunRecordCommand $command,
        Script $script,
        Actor $actor,
        CreateScriptRunRecordData $data,
    ): Generator {
        $revision = $script->getRevision($command->revisionId);
        $run = $script->createRun($revision, $actor, $data);

        yield new RunScriptBlock($command->scriptId, $run->id);

        return $run;
    }
}
