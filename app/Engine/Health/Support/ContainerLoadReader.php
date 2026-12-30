<?php

declare(strict_types=1);

namespace App\Engine\Health\Support;

use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Health\Enums\MemoryGroup;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ContainerOrigin;
use App\Engine\Updates\Dto\ContainerUsage;
use App\Engine\Updates\Dto\ReportedContainer;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Collection;

/**
 * Reads what each container on the machine takes of it, from what the updater wrote down outside the journal.
 */
final readonly class ContainerLoadReader
{
    /**
     * How many containers a measure names.
     */
    private const int NAMED_LIMIT = 3;

    /**
     * The least of the processor, in percent of one core, and of the memory, that is worth a name.
     */
    private const int PERCENT_MINIMUM = 1;

    private const int BYTE_MINIMUM = 50 * 1024 ** 2;

    /**
     * What the name of a container for tests holds, as the journal asks agents to name one.
     */
    private const string TEST_NAME = 'test';

    public function __construct(
        private UpdateFolder $folder,
        private RunningCommandReader $commands,
        #[Config('journal.copies_folder')]
        private string $copiesFolder,
    ) {}

    /**
     * The load of every container that runs; none while the updater does not report.
     *
     * @return Option<list<ContainerLoad>>
     */
    public function read(): Option
    {
        if (! $this->folder->isReporting()) {
            return new None();
        }

        $usages = $this->folder->usages();
        $loads = [];

        foreach ($this->folder->containers() as $container) {
            foreach (Option::fromValue($usages[$container->name] ?? null) as $usage) {
                $loads[] = self::loadOf($container, $usage->processorPercent(), $usage->memoryBytes());
            }
        }

        $origins = $this->folder->origins();

        foreach ($this->folder->outsideUsages() as $usage) {
            $loads[] = $this->outsideLoadOf($usage, Option::fromArraysValue($origins, $usage->name));
        }

        return new Some($loads);
    }

    /**
     * The containers that take most of the processor of a machine with so many cores, the heaviest first.
     *
     * @param  list<ContainerLoad>  $loads
     * @param  int  $cores
     * @return list<HealthCauseData>
     */
    public function heaviestOnProcessor(array $loads, int $cores): array
    {
        $percents = array_map(static fn (ContainerLoad $load): float => $load->processorPercent / $cores, $loads);

        return $this->heaviest($loads, $percents, self::PERCENT_MINIMUM, HealthUnit::Percent);
    }

    /**
     * The memory in use by what it belongs to, the largest first. What no container takes is a group of its own, so the
     * groups add up to what is used.
     *
     * @param  list<ContainerLoad>  $loads
     * @param  int  $usedBytes
     * @return list<HealthCauseData>
     */
    public function groupsInMemory(array $loads, int $usedBytes): array
    {
        $members = array_fill_keys(array_column(MemoryGroup::cases(), 'value'), []);

        foreach ($loads as $load) {
            $members[$load->group->value][] = $load;
        }

        $totals = array_map(self::bytesOf(...), $members);

        $totals = array_filter($totals, static fn (int $bytes): bool => $bytes >= self::BYTE_MINIMUM);
        $other = $usedBytes - array_sum($totals);

        if ($other >= self::BYTE_MINIMUM) {
            $totals[MemoryGroup::Other->value] = $other;
        }

        arsort($totals);

        $commandFacts = isset($totals[MemoryGroup::Agents->value]) ? $this->commands->factsOfOldest() : [];
        $causes = [];

        foreach ($totals as $key => $bytes) {
            $group = MemoryGroup::from($key);

            $causes[] = self::groupCause($group, $bytes, $members[$key], $commandFacts);
        }

        return $causes;
    }

    /**
     * The group as a cause, with the containers that take most of it.
     *
     * @param  MemoryGroup  $group
     * @param  int  $bytes
     * @param  list<ContainerLoad>  $members
     * @param  array<string, string>  $commandFacts  what runs in the containers of the agents
     * @return HealthCauseData
     */
    private static function groupCause(
        MemoryGroup $group,
        int $bytes,
        array $members,
        array $commandFacts,
    ): HealthCauseData {
        $facts = self::factsOfMembers($group, $members);

        if ($group->is(MemoryGroup::Agents)) {
            $facts = [...$facts, ...$commandFacts];
        }

        $href = Option::when($group->is(MemoryGroup::Journal), static fn (): string => route('settings.services'));

        return HealthCauseData::of($group->label(), HealthUnit::Bytes->write($bytes), $facts, $href);
    }

    /**
     * How many containers of agents or tests there are, whose names say nothing; else those that take most.
     *
     * @param  MemoryGroup  $group
     * @param  list<ContainerLoad>  $members
     * @return array<string, string>
     */
    private static function factsOfMembers(MemoryGroup $group, array $members): array
    {
        if ($members !== [] && ($group->is(MemoryGroup::Agents) || $group->is(MemoryGroup::Tests))) {
            return [__('core.engine.health.fact.containers') => (string) count($members)];
        }

        return collect($members)
            ->groupBy('name')
            ->map(static fn (Collection $alike): int => (int) $alike->sum('memoryBytes'))
            ->sortDesc()
            ->take(self::NAMED_LIMIT)
            ->map(static fn (int $taken): string => HealthUnit::Bytes->write($taken))
            ->all();
    }

    /**
     * The bytes the containers take together.
     *
     * @param  list<ContainerLoad>  $loads
     * @return int
     */
    private static function bytesOf(array $loads): int
    {
        return array_sum(array_column($loads, 'memoryBytes'));
    }

    /**
     * The heaviest containers by the amount, each that takes at least the least.
     *
     * @param  list<ContainerLoad>  $loads
     * @param  list<float>  $amounts  what each of them takes
     * @param  int  $least
     * @param  HealthUnit  $unit
     * @return list<HealthCauseData>
     */
    private function heaviest(array $loads, array $amounts, int $least, HealthUnit $unit): array
    {
        arsort($amounts);

        $heaviest = array_filter(
            array_slice($amounts, 0, self::NAMED_LIMIT, preserve_keys: true),
            static fn (float $amount): bool => $amount >= $least,
        );

        $holdsAgents = array_any($heaviest, static fn (float $amount, int $index): bool => $loads[$index]->holdsAgents);
        $commandFacts = $holdsAgents ? $this->commands->factsOfOldest() : [];
        $causes = [];

        foreach ($heaviest as $index => $amount) {
            $causes[] = $this->causeOf($loads[$index], $unit->write($amount), $commandFacts);
        }

        return $causes;
    }

    /**
     * The container as a cause; one of the agents with the command that runs there.
     *
     * @param  ContainerLoad  $load
     * @param  string  $value
     * @param  array<string, string>  $commandFacts  what runs in the containers of the agents
     * @return HealthCauseData
     */
    private function causeOf(ContainerLoad $load, string $value, array $commandFacts): HealthCauseData
    {
        $facts = [__('core.engine.health.fact.container') => $load->container];

        if ($load->holdsAgents) {
            $facts = [...$facts, ...$commandFacts];
        }

        $href = Option::when($load->isOfJournal, static fn (): string => route('settings.services'));

        return HealthCauseData::of($load->name, $value, $facts, $href);
    }

    /**
     * What a container takes that is not of the journal, under its own name.
     *
     * @param  ContainerUsage  $usage
     * @param  Option<ContainerOrigin>  $origin
     * @return ContainerLoad
     */
    private function outsideLoadOf(ContainerUsage $usage, Option $origin = new None()): ContainerLoad
    {
        return new ContainerLoad(
            name: $usage->name,
            container: $usage->name,
            holdsAgents: false,
            processorPercent: $usage->processorPercent(),
            memoryBytes: $usage->memoryBytes(),
            isOfJournal: false,
            group: $this->outsideGroupOf($usage->name, $origin),
        );
    }

    /**
     * A test by its name, else the work of an agent by a copy it was started from or mounts, else another project.
     *
     * @param  string  $name
     * @param  Option<ContainerOrigin>  $origin
     * @return MemoryGroup
     */
    private function outsideGroupOf(string $name, Option $origin = new None()): MemoryGroup
    {
        if (str_contains($name, self::TEST_NAME)) {
            return MemoryGroup::Tests;
        }

        $isOfCopy = $origin->filter(fn (ContainerOrigin $found): bool => $found->isUnder($this->copiesFolder));

        if ($isOfCopy->isDefined()) {
            return MemoryGroup::Agents;
        }

        return MemoryGroup::Projects;
    }

    /**
     * What the container takes, under the words for what it does.
     */
    private static function loadOf(ReportedContainer $container, float $percent, int $memoryBytes): ContainerLoad
    {
        $name = $container->role()->getOrElse($container->service);

        $holdsAgents = $container->holdsAgents();
        $group = $holdsAgents ? MemoryGroup::Agents : MemoryGroup::Journal;

        return new ContainerLoad(
            $name,
            $container->name,
            $holdsAgents,
            $percent,
            $memoryBytes,
            group: $group,
        );
    }
}
