<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which questions a list shows: every one or the open ones.
 */
enum QuestionListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Open = 'open';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('questions.filters.list.label.all'),
            self::Open => __('questions.filters.list.label.open'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Open => $query->scopes(['open']),
        };
    }
}
