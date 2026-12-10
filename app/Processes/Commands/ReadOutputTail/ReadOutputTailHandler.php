<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadOutputTail;

use App\Agents\Dtos\EvidenceRange;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Data\OutputTail;
use App\Processes\Models\ProcessRun;
use App\Processes\StoredOutput;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Shell\Enums\EvidenceSource;
use App\Support\Resolver\Attributes\Bind;

final readonly class ReadOutputTailHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId')]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private StoredOutput $output,

    ) {}

    public function handle(ReadOutputTailCommand $command): OutputTail
    {
        $run = $this->run->resolve();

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
