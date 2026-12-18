<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which messages of an inbox a list shows: every one or the replies.
 */
enum MessageListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Replies = 'replies';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('inboxes.filters.message_list.label.all'),
            self::Replies => __('inboxes.filters.message_list.label.replies'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Replies => $query->scopes(['replying']),
        };
    }
}
