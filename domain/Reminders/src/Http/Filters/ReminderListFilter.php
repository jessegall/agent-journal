<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\Reminders\Enums\ReminderStatus;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which reminders a list shows: every one, those that wait or those that are done.
 */
enum ReminderListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Waiting = 'waiting';
    case Done = 'done';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('reminders.filters.list.label.all'),
            self::Waiting => __('reminders.filters.list.label.waiting'),
            self::Done => __('reminders.filters.list.label.done'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Waiting => $query->scopes(['withStatuses' => [ReminderStatus::Waiting]]),
            self::Done => $query->scopes(['withStatuses' => [ReminderStatus::Done]]),
        };
    }
}
