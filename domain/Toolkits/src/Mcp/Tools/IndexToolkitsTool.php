<?php

declare(strict_types=1);

namespace Domain\Toolkits\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Toolkits\Catalogue\CatalogueEntrySource;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<ToolkitEntry>
 */
#[Name('toolkits_index')]
#[Description('toolkits.mcp.tools.index.description')]
final class IndexToolkitsTool extends IndexTool
{
    protected bool $isNumbered = false;

    #[Override]
    protected function query(Request $request): Builder
    {
        return ToolkitEntry::query()->available()->orderedByName();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        $entry = $record->frozen();

        return [
            'toolkit' => $record->key,
            'name' => $record->name,
            'version' => $record->version,
            'type' => $record->type->value,
            'origin' => $record->origin->value,
            'contents' => array_keys($entry->linkedPins()),
        ];
    }

    /**
     * The commands of each toolkit and whether it is part of the base, from everything the toolkits of the page reach.
     */
    #[Override]
    protected function pageFactsOf(Collection $records): array
    {
        $tree = new CatalogueEntrySource()->treeOf($records->values()->all());
        $facts = [];

        foreach ($records as $record) {
            $entry = $record->frozen();

            $facts[$record->getKey()] = [
                'commands' => $tree->commandsUnder($entry),
                'isInBase' => $tree->isInBase($entry),
            ];
        }

        return $facts;
    }

    #[Override]
    protected function filterType(): string
    {
        return ToolkitListFilter::class;
    }
}
