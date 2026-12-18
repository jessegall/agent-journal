<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\Documents\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which documents a list shows: every one, the open ones or the settled ones.
 */
enum DocumentListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Open = 'open';
    case Settled = 'settled';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('documents.filters.list.label.all'),
            self::Open => __('documents.filters.list.label.open'),
            self::Settled => __('documents.filters.list.label.settled'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Open => $query->scopes(['withStatuses' => [DocumentStatus::Open]]),
            self::Settled => $query->scopes(['withStatuses' => [DocumentStatus::Settled]]),
        };
    }
}
