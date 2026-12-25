<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\Instructions\Enums\InstructionStatus;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which instructions a list shows: every one, the active ones or the proposed ones.
 */
enum InstructionListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Active = 'active';
    case Proposed = 'proposed';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('instructions.filters.list.all'),
            self::Active => __('instructions.filters.list.active'),
            self::Proposed => __('instructions.filters.list.proposed'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Active => $query->scopes(['withStatuses' => [InstructionStatus::Active]]),
            self::Proposed => $query->scopes(['withStatuses' => [InstructionStatus::Proposed]]),
        };
    }
}
