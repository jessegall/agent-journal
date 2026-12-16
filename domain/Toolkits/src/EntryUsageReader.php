<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Toolkits\Data\ImageBlockData;
use Domain\Toolkits\Data\ToolkitEntryListItemData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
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
        $source = new CatalogEntrySource();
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

        return $item->withBlock(ImageBlockData::plain($frozen, $tree, ToolkitListFilter::addressOf($entry)));
    }

    /**
     * Where one entry is now as a badge, green once an image has it.
     */
    public function stateOf(ToolkitEntry $entry): ReaderStateData
    {
        $source = new CatalogEntrySource();
        $isInBase = $source->treeOf([$entry])->isInBase($entry->frozen());
        $count = $source->profileCounts([$entry->key])[$entry->key] ?? 0;
        $tone = $isInBase || $count > 0 ? StateTone::Good : StateTone::Quiet;

        return ReaderStateData::from(['label' => self::usageOf($isInBase, $count), 'tone' => $tone]);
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
