<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Enums\Icon;
use Carbon\CarbonInterface;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A command as its chat mark opens it: the command line, the last lines it printed, how long it ran so far, its exit
 * code once known, whether it still runs, and how long each segment of it ran.
 */
#[TypeScript]
final class ProcessMarkData extends JournalData
{
    /**
     * @param  string  $processId
     * @param  string  $type  what the command is, such as Test
     * @param  Icon  $icon  the icon of its type
     * @param  string  $command
     * @param  Option<string>  $output  none while it printed nothing
     * @param  string  $emptyText
     * @param  int  $elapsedMs
     * @param  Option<int>  $exitCode  none while it runs, and when its driver did not report one
     * @param  bool  $isRunning
     * @param  bool  $isWaiting  whether it waits for something elsewhere, so its time stands still
     */
    public function __construct(
        public readonly string $processId,
        public readonly string $type,
        public readonly Icon $icon,
        public readonly string $command,
        public readonly Option $output,
        public readonly string $emptyText,
        public readonly int $elapsedMs,
        public readonly Option $exitCode,
        public readonly bool $isRunning,
        public readonly bool $isWaiting,
    ) {}

    /**
     * The command as it stands now: timed until now while it runs, and until it last changed once it ended.
     *
     * @param  ProcessObservation  $observation
     * @param  CarbonInterface  $now
     * @return self
     */
    public static function fromObservation(ProcessObservation $observation, CarbonInterface $now): self
    {
        $process = $observation->process;

        return new self(
            $process->id,
            $process->type->label(),
            $process->type->icon(),
            $process->command,
            $process->output,
            CommandCardData::emptyTextOf($observation),
            $observation->elapsedMs($now),
            $process->exitCode,
            $observation->isRunning(),
            $process->waitingSince->isDefined(),
        );
    }
}
