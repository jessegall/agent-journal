<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadOutputTail;

use App\Agents\Dtos\EvidenceRange;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Data\OutputTail;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;
use App\Processes\Models\SegmentRun;
use App\Processes\StoredOutput;
use App\Shell\Enums\EvidenceSource;
use App\Shell\Models\EvidenceRead;

final readonly class ReadOutputTailHandler implements CommandHandler
{
    public function __construct(private StoredOutput $output) {}

    public function handle(ReadOutputTailCommand $command): OutputTail
    {
        $run = ProcessRun::query()->whereKey($command->processRunId)->sole();
        $attempt = SegmentRun::findLatestAttemptAt($run, $command->segment);
        $tail = $this->output->tail($attempt, $command->stream, $command->lines);

        $source = EvidenceSource::of($command->stream);

        $range = EvidenceRange::bytes(
            $attempt->id,
            $source,
            $tail['before'],
            $tail['end'],
        );

        EvidenceRead::createMany($run, $command->dispatchedBy(), [$range], RunOutcome::resolveVersionOf($run->id));

        return new OutputTail(
            'diagnostic output',
            $command->stream->value,
            $tail['text'],
            $tail['before'],
            $tail['end'],
        );
    }
}
