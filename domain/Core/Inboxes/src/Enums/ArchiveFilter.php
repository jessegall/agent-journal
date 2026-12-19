<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which inboxes a list shows: the active ones, or those in the archive.
 */
enum ArchiveFilter: string implements ListFilter
{
    use ComparesSelf;
    case Active = 'active';
    case Archived = 'archived';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::Active => __('inboxes.filters.archive.label.active'),
            self::Archived => __('inboxes.filters.archive.label.archived'),
        };
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::Active => $query->scopes('notArchived'),
            self::Archived => $query->scopes('archived'),
        };
    }
}
