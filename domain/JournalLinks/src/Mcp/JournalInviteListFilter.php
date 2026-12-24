<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Mcp;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which invites are listed: those that still work, or every one.
 */
enum JournalInviteListFilter: string implements ListFilter
{
    use ComparesSelf;

    case Open = 'open';
    case All = 'all';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return __("journal-links.invite_filter.{$this->value}");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filter(Builder $query): void
    {
        if ($this->is(self::Open)) {
            $query->scopes(['open']);
        }
    }
}
