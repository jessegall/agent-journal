<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Chat\Http\Menus\FileMenu;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The files given in the viewer's chats, newest first, each to download, with the chat it was given in or that it is
 * shared.
 *
 * @extends ListPageLayout<Upload>
 */
abstract class FilesPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(InboxesApi::class)]
    public InboxesApi $inboxes;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * The title of the files list.
     */
    #[Override]
    final protected function title(): string
    {
        return __('chat.files.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListQuery
    {
        $records = $this->inboxes->uploadPaginator($this->current->actor(), self::PAGE_SIZE, $this->searchWords());

        return new ListQuery($records);
    }

    /**
     * Draws a file with its size and where it lies, linked to its download.
     *
     * @param  Upload  $record
     * @return ListPageItemData
     */
    #[Override]
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('chats.uploads.show', [$record->inbox_id, $record->id]);
        $location = $record->isShared() ? 'Shared' : __('chat.files.location');
        $size = Number::fileSize($record->size);

        $item = ListPageItemData::from([
            'key' => $record->id,
            'label' => $record->name,
            'line' => "{$location} · {$size}",
            'href' => $href,
            'icon' => Icon::File,
            'actions' => $this->actionsOf($record),
        ]);

        return $item->withContextMenu(FileMenu::markOf($record->id));
    }

    /**
     * The notice shown while no file was given in a chat.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::File,
            'title' => __('chat.files.empty_notice.title'),
            'text' => __('chat.files.empty_notice.text'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('files.index');
    }

    /**
     * What a file offers: to move it to the shared folder while it is not there yet.
     *
     * @return list<PageActionData>
     */
    private function actionsOf(Upload $upload): array
    {
        if ($upload->isShared()) {
            return [];
        }

        $href = route('chats.uploads.share', [$upload->inbox_id, $upload->id]);

        return [
            PageActionData::post(__('chat.files.actions_of.label'), $href, ['results']),
        ];
    }
}
