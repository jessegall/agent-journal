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
     * Records each reported change under the run, those of a native agent's command under that native agent.
     */
    public function handle(DriverRun $run, RecordFileChangesData $data): DriverRun
    {
        $nativeKey = $data->call->flatMap($run->callingNativeKeyOf(...));

        $own = RunFiles::of($run)->withoutChangesOfOthers($data, $nativeKey);

        $run->recordFileChanges($own, $nativeKey);

        return $run;
    }
}
