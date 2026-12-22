<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\Toolkits\Enums\ImageStatus;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which images a list shows: every one, or those whose last build failed.
 */
enum ImageListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Failed = 'failed';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('toolkits.filters.all_images'),
            self::Failed => __('toolkits.filters.failed_images'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Failed => $query->scopes(['withStatus' => [ImageStatus::Failed]]),
        };
    }
}
