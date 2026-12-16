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
 * Which entries the catalogue lists: the kits, the tools, the install steps, or everything made here.
 */
enum ToolkitListFilter: string implements ListFilter
{
    use ComparesSelf;

    case Toolkits = '';
    case Tools = 'tools';
    case Steps = 'steps';
    case Local = 'local';

    /**
     * The address of an entry, with the catalogue beside it showing entries of its type.
     */
    public static function addressOf(ToolkitEntry $entry): string
    {
        $filter = match ($entry->type) {
            EntryType::Toolkit => self::Toolkits,
            EntryType::Tool => self::Tools,
            EntryType::Step => self::Steps,
        };
        $values = array_filter([
            'entry' => $entry->id,
            'filter' => $filter->value,
        ]);

        return route('toolkits.show', $values);
    }

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::Toolkits => __('toolkits.filters.toolkits'),
            self::Tools => __('toolkits.filters.tools'),
            self::Steps => __('toolkits.filters.steps'),
            self::Local => __('toolkits.filters.local'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::Toolkits => $query->scopes(['ofType' => [EntryType::Toolkit]]),
            self::Tools => $query->scopes(['ofType' => [EntryType::Tool]]),
            self::Steps => $query->scopes(['ofType' => [EntryType::Step]]),
            self::Local => $query->scopes(['ofOrigin' => [EntryOrigin::Local]]),
        };
    }
}
