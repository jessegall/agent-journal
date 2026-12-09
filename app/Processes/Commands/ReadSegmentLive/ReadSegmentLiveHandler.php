<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadSegmentLive;

use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Concerns\AdvancesLiveReaders;
use App\Processes\Data\LiveSegmentInterpretation;
use App\Processes\Models\SegmentRun;
use App\Processes\RunUpdateThrottle;
use App\Processes\StoredOutput;
use App\Shell\ActiveRuleSet;
use App\Shell\ShellRuleRegistry;
use Psr\Log\LoggerInterface;

final readonly class ReadSegmentLiveHandler implements CommandHandler
{
    use AdvancesLiveReaders;

    public function __construct(
        private ShellRuleRegistry $startupRules,
        private ActiveRuleSet $activeRules,
        private AgentTextRenderer $texts,
        private StoredOutput $output,
        private RunUpdateThrottle $updateThrottle,
        private LoggerInterface $log,
    ) {}

    public function handle(ReadSegmentLiveCommand $command): LiveSegmentInterpretation
    {
        $segment = SegmentRun::ownedForUpdate($command->segmentRunId);
        $text = $this->readLive($segment);

        return new LiveSegmentInterpretation($text);
    }
}
