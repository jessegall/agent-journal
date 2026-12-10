<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReadOutputTail;

use App\Agents\Dtos\EvidenceRange;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Data\OutputTail;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\StoredOutput;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Shell\Enums\EvidenceSource;
use App\Deprecated\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;

/**
 * @deprecated
 */
final readonly class ReadOutputTailHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private StoredOutput $output,

    ) {}

    public function handle(ReadOutputTailCommand $command): OutputTail
    {
        $run = $this->run->byId($command->processRunId)->resolve();

        $attempt = $run->latestAttemptAt($command->segment)->get();

        $stream = $command->stream;

        $window = $attempt->outputTailWindow($stream);
        $tail = $this->output->lastLinesOf($window, $command->lines);
        $source = EvidenceSource::of($stream);
        $range = EvidenceRange::bytes(
            $attempt->id,
            $source,
            $tail['before'],
            $tail['end'],
        );

        $run->createEvidenceReads($command->actor(), [$range], $run->outcome_version);

        return new OutputTail(
            'diagnostic output',
            $stream->value,
            $tail['text'],
            $tail['before'],
            $tail['end'],
        );
    }
}
