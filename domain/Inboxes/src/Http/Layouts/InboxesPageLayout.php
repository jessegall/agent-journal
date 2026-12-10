<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The inboxes the current actor is in, newest first: the list every inbox page shows.
 *
 * @extends ListPageLayout<Inbox>
 */
abstract class InboxesPageLayout extends ListPageLayout
{
    public function __construct(protected readonly InboxesDomain $inboxes, private readonly CurrentActor $current) {}

    final protected function component(): string
    {
        return 'inboxes/Index';
    }

    /**
     * The title of the inboxes list.
     */
    final protected function title(): string
    {
        return 'Inboxes';
    }

    final protected function query(): Builder
    {
        return $this->inboxes->listQuery($this->current->actor());
    }

    /**
     * The list item for an inbox, linking to its page.
     *
     * @param  Inbox  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('inboxes.show', $record->id);

        return new ListPageItemData($record->id, $record->label, null, $href, Icon::Speech);
    }

    /**
     * The notice shown while there are no inboxes.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Speech, 'No inboxes yet', 'An inbox holds the messages its members write.');
    }

    final protected function listHref(): string
    {
        return route('inboxes.index');
    }
}
