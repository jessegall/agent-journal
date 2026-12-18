<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\Rules\Enums\RuleStatus;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which rules a list shows: every one, the active ones or the proposed ones.
 */
enum RuleListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Active = 'active';
    case Proposed = 'proposed';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('rules.filters.list.label.all'),
            self::Active => __('rules.filters.list.label.active'),
            self::Proposed => __('rules.filters.list.label.proposed'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Active => $query->scopes(['withStatuses' => [RuleStatus::Active]]),
            self::Proposed => $query->scopes(['withStatuses' => [RuleStatus::Proposed]]),
        };
    }
}
