<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Data\ImageBlockData;
use Domain\Toolkits\Data\ToolkitEntryListItemData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * Says of toolkits and tools which commands they give and in how many images they are.
 */
final readonly class EntryUsageReader
{
    /**
     * The entries as the items of the list, in their order.
     *
     * @param  list<ToolkitEntry>  $entries
     * @return list<ToolkitEntryListItemData>
     */
    public function itemsOf(array $entries): array
    {
        $source = new CatalogueEntrySource();
        $tree = $source->treeOf($entries);
        $keys = array_map(static fn (ToolkitEntry $entry): string => $entry->key, $entries);
        $counts = $source->profileCounts($keys);
        $items = [];

        foreach ($entries as $entry) {
            $items[] = self::itemOf($entry, $tree, $counts[$entry->key] ?? 0);
        }

        return $items;
    }

    /**
     * One entry as an item; a toolkit that changes something on an image carries its block to put on one.
     */
    private static function itemOf(ToolkitEntry $entry, EntryTree $tree, int $count): ToolkitEntryListItemData
    {
        $frozen = $entry->frozen();
        $isInBase = $tree->isInBase($frozen);
        $commands = implode(', ', $tree->commandsUnder($frozen));
        $address = route('toolkits.show', $entry->id);

        $item = ToolkitEntryListItemData::of($entry->id, $entry->name, $entry->type->icon(), $address)
            ->withLine($commands)
            ->withUsage(self::usageOf($isInBase, $count));

        if ($isInBase || $entry->type->isNot(EntryType::Toolkit)) {
            return $item;
        }

        return $item->withBlock(ImageBlockData::ofEntry($entry, $tree));
    }

    /**
     * The words for an entry the agent image already holds, or one in that many images.
     */
    private static function usageOf(bool $isInBase, int $count): string
    {
        if ($isInBase) {
            return __('toolkits.usage.base');
        }

        return trans_choice('toolkits.usage.images', $count);
    }
}
