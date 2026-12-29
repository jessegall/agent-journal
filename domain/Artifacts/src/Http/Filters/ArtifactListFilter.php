<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\Artifacts\Enums\ArtifactType;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which artifacts a list shows: every one, the designs, the reports or the design systems.
 */
enum ArtifactListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Designs = 'designs';
    case Reports = 'reports';
    case Systems = 'systems';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('artifacts.filters.list.label.all'),
            self::Designs => __('artifacts.filters.list.label.designs'),
            self::Reports => __('artifacts.filters.list.label.reports'),
            self::Systems => __('artifacts.filters.list.label.systems'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Designs => $query->scopes(['forType' => [ArtifactType::Design]]),
            self::Reports => $query->scopes(['forType' => [ArtifactType::Report]]),
            self::Systems => $query->scopes(['forType' => [ArtifactType::System]]),
        };
    }
}
