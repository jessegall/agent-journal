<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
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

    /**
     * The page's Inertia component.
     */
    #[Override]
    final public function component(): string
    {
        return 'inboxes/Index';
    }

    /**
     * The title of the inboxes list.
     */
    #[Override]
    final protected function title(): string
    {
        return 'Inboxes';
    }

    #[Override]
    final protected function query(): ListQuery
    {
        $actor = $this->current->actor();

        return new ListQuery(Inbox::query()->withMember($actor)->newestFirst()->withUnreadCount($actor));
    }

    /**
     * The notice shown while there are no inboxes.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Speech,
            'title' => 'No inboxes yet',
            'text' => 'An inbox holds the messages between you and your agents.',
        ]);
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('inboxes.index');
    }
}
