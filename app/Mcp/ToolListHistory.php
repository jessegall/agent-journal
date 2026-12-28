<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Mcp\Data\ToolDescriptionData;
use App\Mcp\Data\ToolSnapshotData;
use Illuminate\Contracts\Cache\Repository;
use Laravel\Mcp\Server\Tool;

/**
 * Keeps which list of tools each run read last, and how every tool was described in each version, so the
 * difference can be given after an update.
 */
final class ToolListHistory
{
    /**
     * How many days the list a run read is remembered.
     */
    private const int RUN_DAYS = 30;

    /**
     * How many days the descriptions of a version are kept, as an agent may come back to its session long after.
     */
    private const int VERSION_DAYS = 365;

    /**
     * For how many seconds the version a run would read now is not worked out again: the tools of its project come into it.
     */
    private const int CURRENT_SECONDS = 60;

    public function __construct(
        private readonly Repository $cache,
        private readonly ToolIndex $index,
        private readonly ToolInputReader $inputs,
        private readonly ToolSnapshotRegistry $snapshots,
    ) {}

    /**
     * Remembers that the run read the list of tools as it is now.
     */
    public function rememberReadBy(string $runId): void
    {
        $version = $this->currentSnapshot()->version;

        $this->cache->put(self::runKey($runId), $version, now()->addDays(self::RUN_DAYS));
        $this->cache->put(self::currentKey($runId), $version, self::CURRENT_SECONDS);
    }

    /**
     * The version of the list the run read last; none for a run that read none.
     *
     * @param  string  $runId
     * @return Option<string>
     */
    public function versionReadBy(string $runId): Option
    {
        return Option::fromValue($this->cache->get(self::runKey($runId)));
    }

    /**
     * Whether the version is that of the list as it is now.
     */
    public function isCurrent(string $version): bool
    {
        return $this->currentSnapshot()->version === $version;
    }

    /**
     * Whether the version is that of the list the run would read now, or would have read a minute ago.
     */
    public function isCurrentFor(string $runId, string $version): bool
    {
        $read = fn (): string => $this->currentSnapshot()->version;

        return $this->cache->remember(self::currentKey($runId), self::CURRENT_SECONDS, $read) === $version;
    }

    /**
     * The version of each tool as it is now, by its name.
     *
     * @return array<string, string>
     */
    public function toolVersions(): array
    {
        return $this->currentSnapshot()->toolVersions;
    }

    /**
     * How the tool is described now; none for a name the journal does not know.
     *
     * @param  string  $tool
     * @return Option<ToolDescriptionData>
     */
    public function descriptionOf(string $tool): Option
    {
        return Option::fromArraysValue($this->currentSnapshot()->descriptions, $tool);
    }

    /**
     * The version of each tool in the list the run read last, by its name; as they are now when that list is not known.
     *
     * @param  Option<string>  $runId
     * @return array<string, string>
     */
    public function toolVersionsReadBy(Option $runId = new None()): array
    {
        return $runId->flatMap($this->versionReadBy(...))
            ->filterNot($this->isCurrent(...))
            ->flatMap(fn (string $version): Option => Option::fromValue($this->cache->get(self::listKey($version))))
            ->getOrCall($this->toolVersions(...));
    }

    /**
     * What is new, gone or different in the tool since the version, a line for each; empty when that version is no longer
     * kept.
     *
     * @param  string  $tool
     * @param  string  $version
     * @return list<string>
     */
    public function changesSince(string $tool, string $version): array
    {
        $kept = Option::fromValue($this->cache->get(self::toolKey($version)))->map(ToolDescriptionData::from(...));

        foreach ($kept as $older) {
            return $this->descriptionOf($tool)
                ->map(static fn (ToolDescriptionData $newer): array => $newer->changesSince($older))
                ->getOrElse([]);
        }

        return [];
    }

    /**
     * The list of tools as it is now.
     */
    private function currentSnapshot(): ToolSnapshotData
    {
        $added = array_map(static fn (Tool $tool): array => $tool->toArray(), $this->index->added());

        return $this->snapshots->snapshotOf($this->index->classes(), $added, $this->snapshotOf(...));
    }

    /**
     * The list of the tools, kept with every description in it.
     *
     * @param  list<class-string>  $classes
     * @param  list<array<string, mixed>>  $added  the tools without a class, as an agent reads them
     * @return ToolSnapshotData
     */
    private function snapshotOf(array $classes, array $added): ToolSnapshotData
    {
        $tools = [...array_map(static fn (string $class): array => app($class)->toArray(), $classes), ...$added];

        $toolVersions = [];
        $descriptions = [];
        $kept = [];

        foreach ($tools as $tool) {
            $name = $tool['name'];

            $description = ToolDescriptionData::from([
                'purpose' => $tool['description'],
                'inputs' => $this->inputs->inputsOf($tool['inputSchema']),
            ]);

            $toolVersion = self::digestOf($description->toArray());

            $descriptions[$name] = $description;

            $toolVersions[$name] = $toolVersion;

            $kept[self::toolKey($toolVersion)] = $description->toArray();
        }

        $version = self::digestOf($tools);

        $kept[self::listKey($version)] = $toolVersions;

        $this->cache->putMany($kept, now()->addDays(self::VERSION_DAYS));

        return ToolSnapshotData::from([
            'version' => $version,
            'toolVersions' => $toolVersions,
            'descriptions' => $descriptions,
        ]);
    }

    /**
     * The values as one short text.
     *
     * @param  array<array-key, mixed>  $values
     * @return string
     */
    private static function digestOf(array $values): string
    {
        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }

    /**
     * Where the list a run read is remembered.
     */
    private static function runKey(string $runId): string
    {
        return "mcp-tools-read:{$runId}";
    }

    /**
     * Where the version of the list a run would read now is kept.
     */
    private static function currentKey(string $runId): string
    {
        return "mcp-tools-now:{$runId}";
    }

    /**
     * Where the version of each tool in a list is kept.
     */
    private static function listKey(string $version): string
    {
        return "mcp-tools-list:{$version}";
    }

    /**
     * Where the description of the version of a tool is kept.
     */
    private static function toolKey(string $toolVersion): string
    {
        return "mcp-tool:{$toolVersion}";
    }
}
