<?php

declare(strict_types=1);

namespace App\Processes\Commands\AdvanceLiveReader;

use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\CountRunUpdate\CountRunUpdateCommand;
use App\Processes\Concerns\AdvancesLiveReaders;
use App\Processes\Data\LiveSegmentInterpretation;
use App\Processes\Models\ProcessRun;
use App\Processes\RunUpdateThrottle;
use App\Processes\StoredOutput;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Shell\ActiveRuleSet;
use App\Shell\ShellRuleRegistry;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Psr\Log\LoggerInterface;

#[Atomic]

/**
 * Advances the segment's live reader, whoever started its run, and counts a live update of the run unless one went out
 * within the last second.
 */
final readonly class AdvanceLiveReaderHandler implements CommandHandler
{
    use AdvancesLiveReaders;

    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId'), Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ShellRuleRegistry $startupRules,
        private ActiveRuleSet $activeRules,
        private AgentTextRenderer $texts,
        private StoredOutput $output,
        private RunUpdateThrottle $updateThrottle,
        private LoggerInterface $log,

    ) {}

    /**
     * @return Generator<int, CountRunUpdateCommand, mixed, LiveSegmentInterpretation>
     */
    public function handle(AdvanceLiveReaderCommand $command): Generator
    {
        $segment = $this->run->resolve()->getSegmentRun($command->segmentRunId);
        $text = $this->readLive($segment);

        if ($this->updateThrottle->isDue($command->processRunId)) {
            yield new CountRunUpdateCommand($command->processRunId, $segment->id);
        }

        return new LiveSegmentInterpretation($text);
    }
}
