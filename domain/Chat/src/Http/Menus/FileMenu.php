<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Data\FileActionsData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\UploadResource;
use Override;

/**
 * The menu of one file given in a chat: its actions, the same as on its preview, and copying its name; none for a file
 * that is gone.
 */
final readonly class FileMenu implements ContextMenu, LazyMenu
{
    /**
     * The key.
     */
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
        return $this->inboxes->findUpload($request->subject)->map(self::menuOf(...));
    }

    /**
     * The mark of the file's menu.
     */
    public static function markOf(string $uploadId): string
    {
        return self::KEY.'/'.$uploadId;
    }

    /**
     * The menu of the file: Download first, then its other actions, then copying its name, and Delete last.
     */
    public static function menuOf(UploadResource $upload): MenuData
    {
        $actions = FileActionsData::fromUpload($upload);
        $copyName = CopyTextMenuActionData::from(['text' => $upload->name]);
        $copy = MenuItemData::action('copy-name', __('chat.file_menu.copy_name'), $copyName, Icon::Copy);

        return MenuData::forSubject(self::KEY, $upload->id, [
            MenuGroupData::ofActions('primary', $actions->primaryActions),
            MenuGroupData::ofActions('related', $actions->actions),
            MenuGroupData::items('copy', [$copy]),
            MenuGroupData::ofDelete($actions->delete),
        ]);
    }
}
