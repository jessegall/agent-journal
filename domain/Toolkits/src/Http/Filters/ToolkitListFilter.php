<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which entries the catalogue lists: the toolkits, the tools, or everything made here.
 */
enum ToolkitListFilter: string implements ListFilter
{
    use ComparesSelf;

    case Toolkits = 'toolkits';
    case Tools = 'tools';
    case Local = 'local';

    /**
     * The address of an entry, beside the tab of its type: a tool beside the tools, and a toolkit or an install step
     * beside the toolkits, as a step is in no tab.
     */
    public static function addressOf(ToolkitEntry $entry): string
    {
        $route = match ($entry->type) {
            EntryType::Tool => 'toolkits.tools.show',
            EntryType::Toolkit, EntryType::Step => 'toolkits.show',
        };

        return route($route, $entry->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::Toolkits => __('toolkits.filters.toolkits'),
            self::Tools => __('toolkits.filters.tools'),
            self::Local => __('toolkits.filters.local'),
        };
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::Toolkits => $query->scopes(['forType' => [EntryType::Toolkit]]),
            self::Tools => $query->scopes(['forType' => [EntryType::Tool]]),
            self::Local => $query->scopes(['forOrigin' => [EntryOrigin::Local]]),
        };
    }
}
