<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\Plugins\Enums\PluginStatus;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which plugins a list shows: every one, those installed, or those a project uses or none does.
 */
enum PluginListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Installed = 'installed';
    case InUse = 'in_use';
    case Unused = 'unused';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('plugins.filters.list.label.all'),
            self::Installed => __('plugins.filters.list.label.installed'),
            self::InUse => __('plugins.filters.list.label.in_use'),
            self::Unused => __('plugins.filters.list.label.unused'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Installed => $query->where('status', PluginStatus::Installed),
            self::InUse => $query->scopes(['inUse']),
            self::Unused => $query->scopes(['unused']),
        };
    }
}
