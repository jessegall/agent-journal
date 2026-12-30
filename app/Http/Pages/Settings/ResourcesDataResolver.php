<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Machine\Dto\MachineDivision;
use App\Engine\Machine\Dto\TotalRange;
use App\Engine\Machine\MachineReader;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\StoredSettingValues;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\DockerMemoryFolder;
use App\Engine\Updates\Dto\ContainerUsage;
use App\Engine\Updates\Dto\ReportedContainer;
use App\Http\Data\ResourceChoiceData;
use App\Http\Data\ResourceCountsData;
use App\Http\Data\ResourceDivisionData;
use App\Http\Data\ResourcesData;
use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * Reads the machine, what was chosen for it, and the division for every choice; none where the machine tells nothing.
 *
 * @implements PageResolver<Option<ResourcesData>>
 */
final readonly class ResourcesDataResolver implements PageResolver
{
    /**
     * The step of the memory for agents, in megabytes.
     */
    private const int AGENT_MEMORY_STEP = 128;

    /**
     * The least memory agents can be given, in megabytes: that of one heavy command.
     */
    private const int AGENT_MEMORY_MINIMUM = 1536;

    public function __construct(
        private MachineReader $machine,
        private MachineShares $shares,
        private StoredSettingValues $chosen,
        private Settings $settings,
        private UpdateFolder $updates,
        private DockerMemoryFolder $docker,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): Option
    {
        if ($this->machine->cores()->isEmpty()) {
            return new None();
        }

        return $this->shares->totalRange()->map($this->resourcesOf(...));
    }

    /**
     * Everything the sliders need.
     */
    private function resourcesOf(TotalRange $range): ResourcesData
    {
        $divisions = $this->divisionsWithin($range);
        $mostAgentMemory = max(self::AGENT_MEMORY_MINIMUM, ...array_column($divisions, 'agents'));
        $counts = $this->countsUpTo($mostAgentMemory);
        $cores = $this->machine->cores()->getOrElse(1);
        $mostCommands = max(2, intdiv($cores, 2));
        $shortPerLong = ProcessQueue::SHORT_PER_LONG;
        $mostAgents = $this->shares->agentsWithin($mostAgentMemory * MachineShares::MEGABYTE)->getOrElse(1);

        return ResourcesData::from([
            'isServer' => $this->shares->isOnServer,
            'computer' => $this->shares->computerBytes()->map(self::megabytes(...))->getOrElse(0),
            'cores' => $cores,
            'containerCores' => $this->shares->coresPerContainer()->getOrElse(1),
            'current' => $this->shares->givenTotalBytes()->map(self::megabytes(...))->getOrElse(0),
            'calculated' => $this->shares->calculatedTotalBytes()->map(self::megabytes(...))->getOrElse(0),
            'comfortable' => $range->comfortableBytes->map(self::megabytes(...)),
            'total' => $this->choiceOf(
                MachineShares::TOTAL,
                self::megabytes($range->leastBytes),
                self::megabytes($range->mostBytes),
                self::megabytes(MachineShares::TOTAL_STEP_BYTES),
            ),
            'agentMemory' => $this->choiceOf(
                MachineShares::AGENT_MEMORY,
                self::AGENT_MEMORY_MINIMUM,
                $mostAgentMemory,
                self::AGENT_MEMORY_STEP,
            ),
            'agents' => $this->choiceOf(MachineShares::AGENTS_AT_ONCE, 1, $mostAgents, 1),
            'commands' => $this->choiceOf(ProcessQueue::LIMIT, 1, $mostCommands, 1),
            'shortCommands' => $this->choiceOf(ProcessQueue::SHORT_LIMIT, 1, $mostCommands * $shortPerLong, 1),
            'shortPerLong' => $shortPerLong,
            'waitsForMemory' => $this->settings->isOn(ProcessQueue::WAITS_FOR_MEMORY),
            'waitsForProcessor' => $this->settings->isOn(ProcessQueue::WAITS_FOR_PROCESSOR),
            'divisions' => $divisions,
            'counts' => $counts,
            'servicesInUse' => $this->inUse(isOfAgents: false),
            'agentsInUse' => $this->inUse(isOfAgents: true),
            'canResizeDocker' => $this->docker->canResizeDocker(),
            'projects' => $this->docker->projects(),
        ]);
    }

    /**
     * The slider of the setting.
     */
    private function choiceOf(string $key, int $least, int $most, int $step): ResourceChoiceData
    {
        return ResourceChoiceData::from([
            'key' => $key,
            'chosen' => $this->chosen->find($key)->map(static fn (SettingValue $chosen): int => (int) $chosen->value),
            'least' => $least,
            'most' => $most,
            'step' => $step,
        ]);
    }

    /**
     * The division of every total that can be chosen.
     *
     * @param  TotalRange  $range
     * @return list<ResourceDivisionData>
     */
    private function divisionsWithin(TotalRange $range): array
    {
        $divisions = [];

        foreach (range($range->leastBytes, $range->mostBytes, MachineShares::TOTAL_STEP_BYTES) as $totalBytes) {
            $divisions[] = $this->shares->divisionOf((int) $totalBytes)
                ->map(
                    static fn (MachineDivision $division): ResourceDivisionData => ResourceDivisionData::of($division),
                );
        }

        return array_merge(...array_map(iterator_to_array(...), $divisions));
    }

    /**
     * The numbers at once up to that much memory for agents, each from the memory on where one of them grows.
     *
     * @param  int  $most
     * @return list<ResourceCountsData>
     */
    private function countsUpTo(int $most): array
    {
        $counts = [];
        $last = '';

        foreach (range(0, $most, self::AGENT_MEMORY_STEP) as $memory) {
            $bytes = $memory * MachineShares::MEGABYTE;
            $agents = $this->shares->agentsWithin($bytes)->getOrElse(1);
            $commands = $this->shares->commandsWithin($bytes)->getOrElse(1);

            if ($last !== "{$agents}/{$commands}") {
                $counts[] = ResourceCountsData::from(compact('memory', 'agents', 'commands'));
            }

            $last = "{$agents}/{$commands}";
        }

        return $counts;
    }

    /**
     * The memory the journal's own services use now, or that of the agents in their own Docker, in megabytes; none when
     * nothing reports it, or not any more.
     *
     * @param  bool  $isOfAgents
     * @return Option<int>
     */
    private function inUse(bool $isOfAgents): Option
    {
        $holders = $this->agentHolders();

        $usages = array_filter(
            $this->updates->usages(),
            static fn (string $name): bool => in_array($name, $holders, true) === $isOfAgents,
            ARRAY_FILTER_USE_KEY,
        );

        $bytes = array_sum(array_map(static fn (ContainerUsage $usage): int => $usage->memoryBytes(), $usages));

        return Option::when($usages !== [] && $this->updates->isReporting(), self::megabytes((int) $bytes));
    }

    /**
     * The names of the containers that hold those of the agents.
     *
     * @return list<string>
     */
    private function agentHolders(): array
    {
        $holders = array_filter(
            $this->updates->containers(),
            static fn (ReportedContainer $container): bool => $container->holdsAgents(),
        );

        return array_column($holders, 'name');
    }

    /**
     * The bytes in megabytes.
     */
    private static function megabytes(int $bytes): int
    {
        return intdiv($bytes, MachineShares::MEGABYTE);
    }
}
