<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the sliders of the Resources section need, all memory in megabytes: the machine, what can be chosen, and the
 * division and the numbers at once for every choice, so the page follows a slider while it moves.
 */
#[TypeScript]
final class ResourcesData extends JournalData
{
    /**
     * @param  bool  $isServer  whether the journal runs on a server, which has no programs of the user
     * @param  int  $computer  all the memory of the computer
     * @param  int  $cores
     * @param  int  $containerCores  how many of them one container of an agent may use
     * @param  int  $current  what Docker has now
     * @param  int  $calculated  what the journal gives Docker when nobody chose it
     * @param  Option<int>  $comfortable  past which total little is left for other programs; none on a server
     * @param  ResourceChoiceData  $total
     * @param  ResourceChoiceData  $agentMemory
     * @param  ResourceChoiceData  $agents
     * @param  ResourceChoiceData  $commands  how many long processes run at once
     * @param  ResourceChoiceData  $shortCommands  how many short ones run beside them
     * @param  int  $shortPerLong  how many short ones there are for each long one while nobody chose their number
     * @param  bool  $waitsForMemory  whether a process waits until the memory it needs is free
     * @param  bool  $waitsForProcessor  whether a long process waits while the processor is full
     * @param  list<ResourceDivisionData>  $divisions  one for every total that can be chosen
     * @param  list<ResourceCountsData>  $counts  from low to high, each from its memory on
     * @param  Option<int>  $servicesInUse  none when nothing reports it
     * @param  Option<int>  $agentsInUse  none when nothing reports it
     * @param  bool  $canResizeDocker  whether Docker can get another amount of memory, for which it restarts
     * @param  list<string>  $projects  the projects that stop while Docker restarts
     */
    public function __construct(
        public readonly bool $isServer,
        public readonly int $computer,
        public readonly int $cores,
        public readonly int $containerCores,
        public readonly int $current,
        public readonly int $calculated,
        public readonly Option $comfortable,
        public readonly ResourceChoiceData $total,
        public readonly ResourceChoiceData $agentMemory,
        public readonly ResourceChoiceData $agents,
        public readonly ResourceChoiceData $commands,
        public readonly ResourceChoiceData $shortCommands,
        public readonly int $shortPerLong,
        public readonly bool $waitsForMemory,
        public readonly bool $waitsForProcessor,
        #[DataCollectionOf(ResourceDivisionData::class)]
        public readonly array $divisions,
        #[DataCollectionOf(ResourceCountsData::class)]
        public readonly array $counts,
        public readonly Option $servicesInUse,
        public readonly Option $agentsInUse,
        public readonly bool $canResizeDocker,
        public readonly array $projects,
    ) {}
}
