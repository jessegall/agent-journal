<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ListQuery;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Chat\Data\FileListItemData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;
use PhpOption\Option;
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
    #[Hidden, FromContainer(InboxesStore::class)]
    public InboxesStore $inboxes;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'files/Index';
    }

    /**
     * The title of the files list.
     */
    final protected function title(): string
    {
        return 'Files';
    }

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
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('chats.uploads.show', [$record->inbox_id, $record->id]);
        $location = $record->isShared() ? 'Shared' : 'Given in a chat';
        $size = Number::fileSize($record->size);

        return FileListItemData::from([
            'key' => $record->id,
            'label' => $record->name,
            'line' => "{$location} · {$size}",
            'href' => $href,
            'shareHref' => $this->shareHrefOf($record),
            'shareLabel' => 'Move to shared',
        ]);
    }

    /**
     * The notice shown while no file was given in a chat.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::File,
            'title' => 'No files yet',
            'text' => 'A file you give in a chat shows here.',
        ]);
    }

    final protected function itemComponent(): Option
    {
        return self::relativeComponent('components/list/FileItem');
    }

    final protected function listHref(): string
    {
        return route('files.index');
    }

    /**
     * Where a file not shared yet is moved to the shared folder; none once it is shared.
     */
    private function shareHrefOf(Upload $upload): string|null
    {
        if ($upload->isShared()) {
            return null;
        }

        return route('chats.uploads.share', [$upload->inbox_id, $upload->id]);
    }
}
