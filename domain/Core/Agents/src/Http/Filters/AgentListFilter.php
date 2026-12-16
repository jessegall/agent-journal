<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which agents a list shows: every one, those the journal runs or those in a terminal on a user's machine.
 */
enum AgentListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = '';
    case Journal = 'journal';
    case Terminal = 'terminal';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('agents.filters.list.label.all'),
            self::Journal => __('agents.filters.list.label.journal'),
            self::Terminal => __('agents.filters.list.label.terminal'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Journal => $query->scopes(['onHeldAccounts']),
            self::Terminal => $query->scopes(['onLocalAccounts']),
        };
    }
}
