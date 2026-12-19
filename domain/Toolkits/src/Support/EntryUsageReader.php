<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Data\ImageBlockData;
use Domain\Toolkits\Data\ToolkitEntryListItemData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * Says of toolkits and tools which commands they give, in how many images a toolkit is and in how many toolkits a tool
 * is.
 */
final readonly class EntryUsageReader
{
    public function __construct(private ToolkitChoiceReader $uses) {}

    /**
     * The toolkits as the items of the list, in their order.
     *
     * @param  list<ToolkitEntry>  $entries
     * @return list<ToolkitEntryListItemData>
     */
    public function itemsOf(array $entries): array
    {
        $source = new CatalogueEntrySource();
        $tree = $source->treeOf($entries);
        $keys = array_map(static fn (ToolkitEntry $entry): string => $entry->key, $entries);
        $counts = $this->uses->countsOf($keys);
        $items = [];

        foreach ($entries as $entry) {
            $items[] = self::itemOf($entry, $tree, $counts[$entry->key]);
        }

        return $items;
    }

    /**
     * The tools as the items of the Tools tab, in their order: each with the install step it comes from and in how many
     * toolkits it is.
     *
     * @param  list<ToolkitEntry>  $tools
     * @return list<ToolkitEntryListItemData>
     */
    public function toolItemsOf(array $tools): array
    {
        $toolkits = ToolkitEntry::query()->available()->forType(EntryType::Toolkit)->get()->values()->all();
        $tree = new CatalogueEntrySource()->treeOf([...$tools, ...$toolkits]);
        $counts = self::toolkitCountsOf($tools, $toolkits, $tree);
        $items = [];

        foreach ($tools as $tool) {
            $items[] = self::toolItemOf($tool, $tree, $counts[$tool->key]);
        }

        return $items;
    }

    /**
     * One toolkit as an item; a toolkit that changes something on an image carries its block to put on one.
     */
    private static function itemOf(ToolkitEntry $entry, EntryTree $tree, int $count): ToolkitEntryListItemData
    {
        $frozen = $entry->frozen();
        $isInBase = $tree->isInBase($frozen);
        $commands = $tree->commandsUnder($frozen);
        $address = ToolkitListFilter::addressOf($entry);
        $isCustom = $entry->origin->is(EntryOrigin::Local);
        $line = self::lineOf($commands, $isCustom, $isInBase);
        $summary = self::summaryOf(count($commands), $isCustom);

        $item = ToolkitEntryListItemData::of($entry->id, $entry->name, $entry->type->icon(), $address)
            ->withLine($line)
            ->withUsage(trans_choice('toolkits.usage.images', $count))
            ->withCommands($commands)
            ->withSummary($summary);

        if ($isInBase || $entry->type->isNot(EntryType::Toolkit)) {
            return $item;
        }

        return $item->withBlock(ImageBlockData::ofEntry($entry, $tree));
    }

    /**
     * One tool as an item: the install step it comes from with its commands, and in how many toolkits it is.
     */
    private static function toolItemOf(ToolkitEntry $tool, EntryTree $tree, int $count): ToolkitEntryListItemData
    {
        $frozen = $tool->frozen();
        $commands = $frozen->availablePrograms();
        $address = ToolkitListFilter::addressOf($tool);
        $stepName = $tree->stepNameOf($frozen);
        $joined = implode(', ', $commands);

        return ToolkitEntryListItemData::of($tool->id, $tool->name, $tool->type->icon(), $address)
            ->withLine(__('toolkits.list.tool_line', [
                'step' => $stepName,
                'commands' => $joined,
            ]))
            ->withUsage(trans_choice('toolkits.usage.toolkits', $count))
            ->withCommands($commands);
    }

    /**
     * How many of the toolkits hold each tool, itself or through a toolkit in them, by the tool's key.
     *
     * @param  list<ToolkitEntry>  $tools
     * @param  list<ToolkitEntry>  $toolkits
     * @param  EntryTree  $tree
     * @return array<string, int>
     */
    private static function toolkitCountsOf(array $tools, array $toolkits, EntryTree $tree): array
    {
        $keys = array_map(static fn (ToolkitEntry $tool): string => $tool->key, $tools);
        $counts = array_fill_keys($keys, 0);

        foreach ($toolkits as $toolkit) {
            foreach ($tree->toolsUnder($toolkit->frozen()) as $held) {
                $key = $held->reference->key;

                if (array_key_exists($key, $counts)) {
                    $counts[$key]++;
                }
            }
        }

        return $counts;
    }

    /**
     * The line of a toolkit's row: its commands, after Custom for one made here or the base image for one it already has.
     *
     * @param  list<string>  $commands
     * @param  bool  $isCustom
     * @param  bool  $isInBase
     * @return string
     */
    private static function lineOf(array $commands, bool $isCustom, bool $isInBase): string
    {
        $joined = implode(', ', $commands);

        if ($isCustom) {
            return __('toolkits.list.custom_line', ['commands' => $joined]);
        }

        if ($isInBase) {
            return __('toolkits.list.base_line', ['commands' => $joined]);
        }

        return $joined;
    }

    /**
     * What a toolkit is in a few words: how many commands it gives, after Custom for one made here.
     */
    private static function summaryOf(int $count, bool $isCustom): string
    {
        if ($isCustom) {
            return trans_choice('toolkits.list.custom_summary', $count);
        }

        return trans_choice('toolkits.list.summary', $count);
    }
}
