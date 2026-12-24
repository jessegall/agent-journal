<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Data\FileActionsData;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Override;

/**
 * The menu of one file given in a chat: its actions, the same as on its preview, and copying its name; none for a file
 * that is gone, or that stands in a chat the viewer may not see.
 */
#[ContextMenu(self::KEY)]
final readonly class FileMenu implements LazyMenu
{
    public const string KEY = 'chat.file';

    public function __construct(private InboxesApi $inboxes, private ChatPolicy $policy) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return $this->inboxes->findUploadById($request->subject)
            ->filter(fn (UploadContract $file): bool => $this->policy->isVisibleTo($request->actor, $file->inboxId))
            ->map(self::menuOf(...));
    }

    /**
     * The menu of the file: Download first, then its other actions, then copying its name, and Delete last.
     */
    public static function menuOf(UploadContract $upload): MenuData
    {
        $actions = FileActionsData::fromUpload($upload);
        $copyName = CopyTextMenuActionData::from(['text' => $upload->name]);
        $copy = MenuItemData::action('copy-name', __('chat.file_menu.copy_name'), $copyName, Icon::Copy);

        return MenuData::forSubject(self::KEY, $upload->id, [
            MenuGroupData::ofActions(MenuGroupData::LEADING, $actions->primaryActions),
            MenuGroupData::ofActions(MenuGroupData::RELATED, $actions->actions),
            MenuGroupData::items('copy', [$copy]),
            MenuGroupData::ofDelete($actions->delete),
        ]);
    }
}
