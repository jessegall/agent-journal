<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Filters;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which messages of an inbox a list shows: every one written to somebody, the replies, or the narration.
 */
enum MessageListFilter: string implements ListFilter
{
    use ComparesSelf;

    case All = 'all';
    case Replies = 'replies';
    case Narration = 'narration';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('inboxes.filters.message_list.label.all'),
            self::Replies => __('inboxes.filters.message_list.label.replies'),
            self::Narration => __('inboxes.filters.message_list.label.narration'),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => $query->scopes(['withoutNarration']),
            self::Replies => $query->scopes(['replying']),
            self::Narration => $query->scopes(['narration']),
        };
    }
}
