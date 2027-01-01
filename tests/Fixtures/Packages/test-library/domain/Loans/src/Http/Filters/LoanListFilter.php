<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which loans a list shows: every one, or those wanted back that nobody has.
 */
enum LoanListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Free = 'free';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('test_library_loans.filters.all'),
            self::Free => __('test_library_loans.filters.free'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Free => $query->scopes(['free', 'unreturned']),
        };
    }
}
