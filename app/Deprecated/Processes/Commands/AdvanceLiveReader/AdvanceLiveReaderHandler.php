<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\AdvanceLiveReader;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\CountRunUpdate\CountRunUpdateCommand;
use App\Deprecated\Processes\Concerns\AdvancesLiveReaders;
use App\Deprecated\Processes\Data\LiveSegmentInterpretation;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\RunUpdateThrottle;
use App\Deprecated\Processes\StoredOutput;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Shell\ActiveRuleSet;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use Psr\Log\LoggerInterface;
use App\Deprecated\Processes\Commands\AdvanceLiveReader\AdvanceLiveReaderCommand;

/**
 * @deprecated
 */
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

        #[Lock]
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
        $segment = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve()->getSegmentRun($command->segmentRunId);
        $text = $this->readLive($segment);

        if ($this->updateThrottle->isDue($command->processRunId)) {
            yield new CountRunUpdateCommand($command->processRunId, $segment->id);
        }

        return new LiveSegmentInterpretation($text);
    }
}
