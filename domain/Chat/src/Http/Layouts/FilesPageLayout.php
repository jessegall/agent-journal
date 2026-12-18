<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\FilePreviewData;
use App\Http\Data\GalleryTileData;
use App\Http\Data\ListLandingData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\FilePreviewType;
use App\Http\Layouts\GalleryPageLayout;
use Domain\Chat\Http\Menus\FileMenu;
use Domain\Core\Inboxes\Enums\FileFilter;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Support\Number;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Domain\Core\Inboxes\Resources\UploadResource;

/**
 * The files given in the viewer's chats, newest first, as tiles that show a small preview of each, with its size and who
 * uploaded it; a tile opens the file's preview beside the grid.
 *
 * @extends GalleryPageLayout<Upload>
 */
abstract class FilesPageLayout extends GalleryPageLayout
{
    #[Hidden, FromContainer(InboxesApi::class)]
    public InboxesApi $inboxes;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(ActorNameReader::class)]
    public ActorNameReader $names;

    /**
     * The title of the files list.
     */
    #[Override]
    final public function title(): string
    {
        return __('chat.files.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListQuery
    {
        $member = $this->current->actor();
        $words = $this->searchWords();
        $filter = $this->chosenFilter()->get();
        $records = $this->inboxes->uploadPaginator($member, self::PAGE_SIZE, $words, $filter);

        return new ListQuery($records);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function resultReloadSignals(): array
    {
        return [
            MessageEvent::class,
        ];
    }

    /**
     * The files of one page as tiles, each named by who gave it, the names read once for the page.
     *
     * @param  list<Upload>  $records
     * @return list<GalleryTileData>
     */
    #[Override]
    final protected function tilesOf(array $records): array
    {
        $actorIds = array_values(array_unique(array_map(self::uploaderIdOf(...), $records)));
        $names = $this->names->namesOf($actorIds);
        $tiles = [];

        foreach ($records as $record) {
            $uploader = Option::fromArraysValue($names, $record->actor_id)->getOrElse($record->actor_id);

            $tiles[] = $this->tileOf($record, $uploader);
        }

        return $tiles;
    }

    /**
     * The actor who gave the file.
     */
    private static function uploaderIdOf(UploadResource $upload): string
    {
        return $upload->actorId;
    }

    /**
     * How one file shows as a tile, named by who gave it.
     */
    private function tileOf(UploadResource $record, string $uploader): GalleryTileData
    {
        $href = route('files.show', $record->id);
        $contentHref = route('files.content', $record->id);
        $size = Number::fileSize($record->size);
        $type = FilePreviewType::labelOf($record);

        $tile = GalleryTileData::from([
            'key' => $record->id,
            'label' => $record->name,
            'line' => __('chat.files.tile_line', ['type' => $type, 'size' => $size, 'uploader' => $uploader]),
            'href' => $href,
            'icon' => Icon::File,
            'thumbnail' => FilePreviewData::thumbnailOf($record, $contentHref),
        ]);

        return $tile->withContextMenu(FileMenu::markOf($record->id));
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
     * No start or landing page: the grid takes the whole width while no file is open.
     *
     * @return Option<ListLandingData>
     */
    #[Override]
    final protected function landing(): Option
    {
        return None::create();
    }

    /**
     * The files by what they are: images, documents, code and the others.
     *
     * @return Option<class-string<FileFilter>>
     */
    #[Override]
    final protected function filterType(): Option
    {
        return new Some(FileFilter::class);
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
     * {@inheritDoc}
     */
    #[Override]
    protected function isSearchable(): bool
    {
        return true;
    }
}
