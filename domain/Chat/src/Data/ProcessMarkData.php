<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Carbon\CarbonInterface;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A command as its chat mark opens it: the command line, the last lines it printed, how long it ran so far, its exit
 * code once known, whether it still runs, and how long each segment of it ran.
 */
#[TypeScript]
final class ProcessMarkData extends JournalData
{
    /**
     * @param  string  $command
     * @param  string  $output
     * @param  string  $emptyText
     * @param  int  $elapsedMs
     * @param  Option<int>  $exitCode  none while it runs, and when its driver did not report one
     * @param  bool  $isRunning
     * @param  array<int, ChatShellSegmentData>  $segments
     */
    public function __construct(
        public readonly string $command,
        public readonly string $output,
        public readonly string $emptyText,
        public readonly int $elapsedMs,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $exitCode,
        public readonly bool $isRunning,
        #[DataCollectionOf(ChatShellSegmentData::class)]
        public readonly array $segments,
    ) {}

    /**
     * The command as it stands now: timed until now while it runs, and until it last changed once it ended.
     *
     * @param  ProcessObservation  $observation
     * @param  list<ShellSegmentTime>  $segments
     * @param  CarbonInterface  $now
     * @return self
     */
    public static function fromObservation(ProcessObservation $observation, array $segments, CarbonInterface $now): self
    {
        $process = $observation->process;
        $isRunning = $process->status->is(ProcessStatus::Running);
        $end = $isRunning ? $now : $observation->updatedAt;
        $elapsedMs = (int) max(0, $observation->createdAt->diffInMilliseconds($end));
        $emptyText = CommandCardData::emptyTextOf($process);
        $shownSegments = ChatShellSegmentData::collect($segments);
        $output = $process->output->getOrElse('');

        return new self(
            $process->command,
            $output,
            $emptyText,
            $elapsedMs,
            $process->exitCode,
            $isRunning,
            $shownSegments,
        );
    }
}
