<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\FinishedPage;
use App\Engine\Domains\Paginated;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ListLandingData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Menus\Actions\StoredChoiceMenuActionData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Data\FilePreviewData;
use Domain\Chat\Data\FileTileData;
use Domain\Chat\Enums\FilePreviewType;
use Domain\Chat\Http\Menus\FileMenu;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\Enums\FileFilter;
use Domain\Core\Inboxes\Events\UploadEvent;
use Domain\Core\Inboxes\UploadFilters;
use Illuminate\Support\Number;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The files given in the viewer's chats, newest first, as tiles that show a small preview of each, with its size and who
 * uploaded it; a tile opens the file's preview beside the grid.
 *
 * @extends ListPageLayout<UploadContract>
 */
abstract class FilesPageLayout extends ListPageLayout
{
    /**
     * The name the browser keeps the viewer's choice of the grid or the list under, as the page reads it.
     */
    private const string VIEW_CHOICE = 'files-view';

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
    final protected function query(): ListSource
    {
        $member = $this->current->actor();
        $words = $this->searchWords();
        $filter = $this->filterIn(FileFilter::class);
        $filters = UploadFilters::forActor($member)->matching($filter)->nameContains($words);

        return new FinishedPage($this->inboxes->findUploads($filters, new Paginated(self::PAGE_SIZE)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function resultReloadSignals(): array
    {
        return [UploadEvent::class];
    }

    /**
     * The files of one page as tiles, each named by who gave it, the names read once for the page.
     *
     * @param  list<UploadContract>  $records
     * @return list<FileTileData>
     */
    #[Override]
    final protected function itemsOf(array $records): array
    {
        $actorIds = array_values(array_unique(array_map(self::uploaderIdOf(...), $records)));
        $names = $this->names->namesOrGone($actorIds);
        $tiles = [];

        foreach ($records as $record) {
            $tiles[] = $this->tileOf($record, $names[$record->actorId]);
        }

        return $tiles;
    }

    /**
     * The actor who gave the file.
     */
    private static function uploaderIdOf(UploadContract $file): string
    {
        return $file->actorId;
    }

    /**
     * How one file shows as a tile, named by who gave it.
     */
    private function tileOf(UploadContract $file, string $uploader): FileTileData
    {
        $href = route('files.show', $file->id);
        $contentHref = route('files.content', $file->id);
        $size = Number::fileSize($file->size);
        $type = FilePreviewType::labelOf($file);

        $tile = FileTileData::from([
            'key' => $file->id,
            'label' => $file->name,
            'line' => __('chat.files.tile_line', [
                'type' => $type,
                'size' => $size,
                'uploader' => $uploader,
            ]),
            'href' => $href,
            'icon' => Icon::File,
            'thumbnail' => FilePreviewData::thumbnailOf($file, $contentHref),
        ]);

        return $tile->withContextMenu(MenuReferenceData::to(FileMenu::class, $file->id));
    }

    /**
     * The page that draws the files as tiles.
     */
    #[Override]
    final public function component(): string
    {
        return 'files/Index';
    }

    /**
     * The grid and the list to choose between.
     */
    #[Override]
    final protected function layoutMenuGroups(): array
    {
        $grid = StoredChoiceMenuActionData::from([
            'name' => self::VIEW_CHOICE,
            'choice' => 'grid',
        ]);

        $list = StoredChoiceMenuActionData::from([
            'name' => self::VIEW_CHOICE,
            'choice' => 'list',
        ]);

        $views = MenuGroupData::items('files-views', [
            MenuItemData::action('grid', __('chat.files.grid_view'), $grid),
            MenuItemData::action('list', __('chat.files.list_view'), $list),
        ]);

        return [$views];
    }

    /**
     * The notice shown while no file was given in a chat.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::File, __('chat.files.empty_notice.title'), __('chat.files.empty_notice.text'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function hasCards(): bool
    {
        return false;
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
     * None: there is no landing page to read again.
     *
     * @return list<class-string>
     */
    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [];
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
