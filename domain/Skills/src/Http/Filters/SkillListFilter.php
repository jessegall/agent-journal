<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which skills a list shows: every one or those every agent must read.
 */
enum SkillListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Required = 'required';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('skills.filters.list.label.all'),
            self::Required => __('skills.filters.list.label.required'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Required => $query->scopes(['required']),
        };
    }
}
