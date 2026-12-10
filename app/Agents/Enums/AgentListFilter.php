<?php

declare(strict_types=1);

namespace App\Agents\Enums;

use App\Http\Pages\ListPage\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The Agents page's filters: the agents still running a session, or every agent that is not deleted.
 *
 * @deprecated
 */
enum AgentListFilter: string implements ListFilter
{
    case Active = '';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::All => 'All',
        };
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
    public function filter(object $query): void
    {
        if ($this === self::Active) {
            $query->whereNull($query->getModel()->qualifyColumn('retired_at'));
        }
    }
}
