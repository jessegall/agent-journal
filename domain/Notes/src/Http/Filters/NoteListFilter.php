<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which notes a list shows: every one, or those without a project.
 */
enum NoteListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case WithoutProject = 'without_project';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('notes.filters.list.label.all'),
            self::WithoutProject => __('notes.filters.list.label.without_project'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::WithoutProject => $query->scopes(['withoutProject']),
        };
    }
}
