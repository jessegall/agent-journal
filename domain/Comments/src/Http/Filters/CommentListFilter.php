<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which comments a list shows: every one, those that start a thread or the replies.
 */
enum CommentListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Threads = 'threads';
    case Replies = 'replies';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('comments.filters.list.label.all'),
            self::Threads => __('comments.filters.list.label.threads'),
            self::Replies => __('comments.filters.list.label.replies'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Threads => $query->scopes(['startingThreads']),
            self::Replies => $query->scopes(['replying']),
        };
    }
}
