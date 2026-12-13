<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\DownloadFileMenuActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Upload;
use Override;
use PhpOption\Option;

/**
 * The menu of one file given in a chat: Download, and Move to shared while it is not shared; none for a file in a chat
 * the viewer is not shown.
 */
final readonly class FileMenu implements ContextMenu, LazyMenu
{
    public const string KEY = 'chat.file';

    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return $this->inboxes->shownUploadOf($request->actor, $request->subject)->map(self::ofUpload(...));
    }

    /**
     * The mark of the file's menu.
     */
    public static function markOf(string $uploadId): string
    {
        return self::KEY.'/'.$uploadId;
    }

    /**
     * The menu of the file.
     */
    private static function ofUpload(Upload $upload): MenuData
    {
        $url = route('chats.uploads.show', [$upload->inbox_id, $upload->id]);
        $download = MenuItemData::action('download', __('chat.file_menu.download'), DownloadFileMenuActionData::from(['url' => $url]), Icon::File);

        return MenuData::forSubject(self::KEY, $upload->id, [
            MenuGroupData::items('file', [$download, ...self::sharingOf($upload)]),
        ]);
    }

    /**
     * Move to shared, while the file is not shared yet.
     *
     * @return list<MenuItemData>
     */
    private static function sharingOf(Upload $upload): array
    {
        if ($upload->isShared()) {
            return [];
        }

        $href = route('chats.uploads.share', [$upload->inbox_id, $upload->id]);
        $share = PageActionData::post(__('chat.files.actions_of.label'), $href, ['results']);

        return [
            MenuItemData::fromPageActionData($share),
        ];
    }
}
