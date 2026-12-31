<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Core\Inboxes\Models\Inbox;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The inboxes the current actor is in, newest first: the list every inbox page shows.
 *
 * @extends ListPageLayout<Inbox>
 */
abstract class InboxesPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Override]
    final public function title(): string
    {
        return __('inboxes.title');
    }

    #[Override]
    final protected function query(): ListSource
    {
        $actor = $this->current->actor();

        return new ListQuery(Inbox::query()->listed()->withMember($actor)->newestFirst()->withUnreadCount($actor));
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Speech, __('inboxes.empty_notice.title'), __('inboxes.empty_notice.text'));
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('inboxes.index');
    }

    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [];
    }
}
