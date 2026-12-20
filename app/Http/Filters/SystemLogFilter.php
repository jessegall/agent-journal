<?php

declare(strict_types=1);

namespace App\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\SystemLog\Enums\LogSeverity;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which lines of the system log show: all, or those of one severity.
 */
enum SystemLogFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Errors = 'errors';
    case Warnings = 'warnings';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('core.filters.system_log.all'),
            self::Errors => __('core.filters.system_log.errors'),
            self::Warnings => __('core.filters.system_log.warnings'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Errors => $query->scopes(['withSeverity' => LogSeverity::Error]),
            self::Warnings => $query->scopes(['withSeverity' => LogSeverity::Warning]),
        };
    }
}
