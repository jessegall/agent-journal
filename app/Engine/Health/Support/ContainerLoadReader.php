<?php

declare(strict_types=1);

namespace App\Engine\Health\Support;

use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ContainerUsage;
use App\Engine\Updates\Dto\ReportedContainer;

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
    private const int LEAST_PERCENT = 1;

    private const int LEAST_BYTES = 50 * 1024 ** 2;

    public function __construct(private UpdateFolder $folder, private RunningCommandReader $commands) {}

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

        return new Some([...$loads, ...array_map(self::outsideLoadOf(...), $this->folder->outsideUsages())]);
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

        return $this->heaviest($loads, $percents, self::LEAST_PERCENT, HealthUnit::Percent);
    }

    /**
     * The containers that take most memory, the heaviest first.
     *
     * @param  list<ContainerLoad>  $loads
     * @return list<HealthCauseData>
     */
    public function heaviestInMemory(array $loads): array
    {
        $bytes = array_map(floatval(...), array_column($loads, 'memoryBytes'));

        return $this->heaviest($loads, $bytes, self::LEAST_BYTES, HealthUnit::Bytes);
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
     */
    private static function outsideLoadOf(ContainerUsage $usage): ContainerLoad
    {
        return new ContainerLoad(
            name: $usage->name,
            container: $usage->name,
            holdsAgents: false,
            processorPercent: $usage->processorPercent(),
            memoryBytes: $usage->memoryBytes(),
            isOfJournal: false,
        );
    }

    /**
     * What the container takes, under the words for what it does.
     */
    private static function loadOf(ReportedContainer $container, float $percent, int $memoryBytes): ContainerLoad
    {
        $name = $container->role()->getOrElse($container->service);

        return new ContainerLoad($name, $container->name, $container->holdsAgents(), $percent, $memoryBytes);
    }
}
