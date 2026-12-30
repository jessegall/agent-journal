<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Enums\ProcessLane;
use App\Engine\Shell\Enums\ProcessStage;
use App\Engine\Shell\Resources\ProcessResource;
use App\Enums\Icon;
use App\Http\Enums\IconStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A process as a row of a list: its name, what it is and whose, how far it is, what shows once it opens, and Stop.
 */
#[TypeScript]
final class ProcessItemData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $type  what it is, such as Test
     * @param  Icon  $icon  the icon of its type
     * @param  string  $command
     * @param  string  $emptyText  what stands in for its output while there is none
     * @param  Option<string>  $lane  the lane it runs or waits in; none for one that ended
     * @param  Option<ProcessMemoryData>  $memory  none when nobody knows what it holds or needs
     * @param  string  $facts  its number and its agent
     * @param  ProcessStateData  $state
     * @param  IconStatus  $iconStatus
     * @param  bool  $hasEnded
     * @param  Option<PageActionData>  $stop  none for one that ended
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $type,
        public readonly Icon $icon,
        public readonly string $command,
        public readonly string $emptyText,
        public readonly Option $lane,
        public readonly Option $memory,
        public readonly string $facts,
        public readonly ProcessStateData $state,
        public readonly IconStatus $iconStatus,
        public readonly bool $hasEnded,
        public readonly Option $stop,
    ) {}

    /**
     * The row of a process with a number, of the agent with the name.
     */
    public static function ofObservation(ProcessObservation $observation, string $agentName): self
    {
        $process = $observation->process;
        $isPending = $process->status->isPending();

        $state = ProcessStateData::ofObservation($observation, CarbonImmutable::now());
        $stop = Option::when($isPending, static fn (): PageActionData => self::stopOf($process));

        $facts = __('core.process.facts', [
            'number' => $process->number->get(),
            'agent' => $agentName,
        ]);

        return new self(
            $process->id,
            $process->name->getOrElse($process->command),
            $process->type->label(),
            $process->type->icon(),
            $process->command,
            $observation->waitReason->getOrElse(__('core.process.no_output')),
            $observation->lane->map(static fn (ProcessLane $lane): string => $lane->label()),
            self::memoryOf($observation),
            $facts,
            $state,
            self::iconStatusOf($observation),
            ! $isPending,
            $stop,
        );
    }

    /**
     * The memory of the process, marked short while the line holds the process up for it.
     *
     * @param  ProcessObservation  $observation
     * @return Option<ProcessMemoryData>
     */
    private static function memoryOf(ProcessObservation $observation): Option
    {
        if ($observation->isShortOfMemory) {
            return $observation->memory->map(ProcessMemoryData::ofShortage(...));
        }

        return $observation->memory->map(ProcessMemoryData::ofMemory(...));
    }

    /**
     * The state its icon shows.
     */
    private static function iconStatusOf(ProcessObservation $observation): IconStatus
    {
        $hasFailed = $observation->process->exitCode->filter(static fn (int $code): bool => $code !== 0)->isDefined();

        return match ($observation->stage()) {
            ProcessStage::Queued => IconStatus::Open,
            ProcessStage::Waiting => IconStatus::Resting,
            ProcessStage::Starting, ProcessStage::Running, ProcessStage::Stopping => IconStatus::Working,
            ProcessStage::Stopped => IconStatus::Cancelled,
            ProcessStage::Finished => $hasFailed ? IconStatus::Failed : IconStatus::Done,
        };
    }

    /**
     * The button that stops the process.
     */
    private static function stopOf(ProcessResource $process): PageActionData
    {
        return PageActionData::ofCommand(__('core.process.stop'), StopProcessCommand::class, $process->id);
    }
}
