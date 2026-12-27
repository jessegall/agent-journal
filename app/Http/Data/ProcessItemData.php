<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Enums\ProcessLane;
use App\Engine\Shell\Resources\ProcessResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A process as a line of a list: its name, what it is and whose, how far it is, the address of its output and Stop.
 */
#[TypeScript]
final class ProcessItemData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  Option<ProcessMemoryData>  $memory  none when nobody knows what it holds or needs
     * @param  string  $facts  its type, its number, its agent and the lane it runs or waits in
     * @param  ProcessStateData  $state
     * @param  bool  $hasEnded
     * @param  string  $href
     * @param  Option<PageActionData>  $stop  none for one that ended
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly Option $memory,
        public readonly string $facts,
        public readonly ProcessStateData $state,
        public readonly bool $hasEnded,
        public readonly string $href,
        public readonly Option $stop,
    ) {}

    /**
     * The line of a process with a number, of the agent with the name.
     */
    public static function ofObservation(ProcessObservation $observation, string $agentName, string $href): self
    {
        $process = $observation->process;
        $isPending = $process->status->isPending();

        $state = ProcessStateData::ofObservation($observation, CarbonImmutable::now());
        $stop = Option::when($isPending, static fn (): PageActionData => self::stopOf($process));

        return new self(
            $process->id,
            $process->name->getOrElse($process->command),
            $observation->memory->map(ProcessMemoryData::ofMemory(...)),
            self::factsOf($observation, $agentName),
            $state,
            ! $isPending,
            $href,
            $stop,
        );
    }

    /**
     * What stands beside how far the process is; one that ended names no lane.
     */
    private static function factsOf(ProcessObservation $observation, string $agentName): string
    {
        $process = $observation->process;

        $facts = __('core.process.facts', [
            'type' => $process->type->label(),
            'number' => $process->number->get(),
            'agent' => $agentName,
        ]);

        return $observation->lane
            ->map(static fn (ProcessLane $lane): string => __('core.process.facts_in_lane', [
                'facts' => $facts,
                'lane' => $lane->label(),
            ]))
            ->getOrElse($facts);
    }

    /**
     * The button that stops the process.
     */
    private static function stopOf(ProcessResource $process): PageActionData
    {
        return PageActionData::ofCommand(__('core.process.stop'), StopProcessCommand::class, $process->id);
    }
}
