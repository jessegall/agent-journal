<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordFileChanges;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunFiles;

#[Handles(RecordFileChangesCommand::class)]
final readonly class RecordFileChangesHandler extends CommandHandler
{
    /**
     * Records each reported change under the run, those of a subagent's command under that subagent.
     */
    public function handle(DriverRun $run, RecordFileChangesData $data): DriverRun
    {
        $nativeSubagentKey = $data->call->flatMap($run->callingSubagentKeyOf(...));

        $own = RunFiles::of($run)->withoutChangesOfOthers($data, $nativeSubagentKey);

        $run->recordFileChanges($own, $nativeSubagentKey);

        return $run;
    }
}
