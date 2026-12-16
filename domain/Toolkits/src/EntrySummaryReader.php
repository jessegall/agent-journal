<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\StepSource;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * Says in one line what each catalogue entry holds: the kits a kit includes and its own tools, the programs of a tool
 * and its install step, and where a step comes from with how many tools use it. A whole page of entries takes two reads.
 */
final readonly class EntrySummaryReader
{
    private const string SEPARATOR = ' · ';

    /**
     * The line of each entry, by its key.
     *
     * @param  list<ToolkitEntry>  $entries
     * @return array<string, string>
     */
    public function summariesOf(array $entries): array
    {
        $names = $this->includedNames($entries);
        $toolCounts = $this->toolCounts($entries);
        $summaries = [];

        foreach ($entries as $entry) {
            $summaries[$entry->key] = match ($entry->type) {
                EntryType::Toolkit => self::kitLine($entry, $names),
                EntryType::Tool => self::toolLine($entry),
                EntryType::Step => self::stepLine($entry, $toolCounts),
            };
        }

        return $summaries;
    }

    /**
     * The names of every kit the entries include, by key.
     *
     * @param  list<ToolkitEntry>  $entries
     * @return array<string, string>
     */
    private function includedNames(array $entries): array
    {
        $keys = [];

        foreach ($entries as $entry) {
            $keys = [
                ...$keys,
                ...$entry->linkedKeys(EntryType::Toolkit),
            ];
        }

        return ToolkitEntry::query()->withKeys($keys)->pluck('name', 'key')->all();
    }

    /**
     * How many available tools each install step among the entries serves, by the step's key.
     *
     * @param  list<ToolkitEntry>  $entries
     * @return array<string, int>
     */
    private function toolCounts(array $entries): array
    {
        $steps = array_filter($entries, static fn (ToolkitEntry $entry): bool => $entry->type->is(EntryType::Step));
        $keys = array_map(static fn (ToolkitEntry $step): string => $step->key, array_values($steps));
        $tools = ToolkitEntry::query()->available()->onAnyStep($keys)->get();

        return $tools->countBy(static fn (ToolkitEntry $tool): string => $tool->linkedKeys(EntryType::Step)[0])->all();
    }

    /**
     * A kit's line, such as Includes Web basics, JavaScript · duckdb, xsv.
     *
     * @param  ToolkitEntry  $kit
     * @param  array<string, string>  $names
     * @return string
     */
    private static function kitLine(ToolkitEntry $kit, array $names): string
    {
        $included = array_map(static fn (string $key): string => $names[$key], $kit->linkedKeys(EntryType::Toolkit));
        $tools = $kit->linkedKeys(EntryType::Tool);
        $parts = [];

        if ($included !== []) {
            $parts[] = __('toolkits.summary.includes', ['names' => implode(', ', $included)]);
        }

        if ($tools !== []) {
            $parts[] = implode(', ', $tools);
        }

        if ($parts === []) {
            return __('toolkits.summary.empty');
        }

        return implode(self::SEPARATOR, $parts);
    }

    /**
     * A tool's line, such as python, python3 · python-runtime.
     */
    private static function toolLine(ToolkitEntry $tool): string
    {
        $programs = implode(', ', $tool->offeredPrograms());
        $step = $tool->linkedKeys(EntryType::Step)[0];

        return implode(self::SEPARATOR, [$programs, $step]);
    }

    /**
     * A step's line, such as Reviewed recipe · 3 tools.
     *
     * @param  ToolkitEntry  $step
     * @param  array<string, int>  $toolCounts
     * @return string
     */
    private static function stepLine(ToolkitEntry $step, array $toolCounts): string
    {
        $tools = trans_choice('toolkits.summary.tools', $toolCounts[$step->key] ?? 0);

        return match ($step->definition->stepSource()) {
            StepSource::Shipped => implode(self::SEPARATOR, [__('toolkits.summary.recipe'), $tools]),
            StepSource::Archive => implode(self::SEPARATOR, [__('toolkits.summary.archive'), $tools]),
            StepSource::Base => $tools,
        };
    }
}
