<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\View;

use App\Http\Pages\ListPage\Contracts\ListFilter;
use Domain\Tasks\Enums\TaskStateGroup;
use Illuminate\Database\Eloquent\Builder;

/**
 * The Tasks page's filters: the open tasks, the done ones, or all of them, which it shows when none is chosen.
 */
enum TaskListFilter: string implements ListFilter
{
    case Open = 'open';
    case Done = 'done';
    case All = '';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Done => 'Done',
            self::All => 'All',
        };
    }

    public function narrow(Builder $query): void
    {
        $group = match ($this) {
            self::Open => TaskStateGroup::Open,
            self::Done => TaskStateGroup::Done,
            self::All => null,
        };

        if ($group !== null) {
            $query->whereIn('status', array_map(fn ($state) => $state->value, $group->states()));
        }
    }
}
