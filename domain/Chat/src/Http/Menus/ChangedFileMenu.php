<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\Actions\SetExpandedMenuActionData;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Str;
use Override;
use PhpOption\Option;

/**
 * The menu of one file a chat's agent changed: Copy path, and Show all lines or Show fewer lines when it has more than a
 * few; none for a change in a chat the viewer is not shown.
 */
final readonly class ChangedFileMenu implements ContextMenu, LazyMenu
{
    public const string KEY = 'chat.changed-file';

    /**
     * How many changed lines show while a file is collapsed.
     */
    public const int SHOWN_LINES = 5;

    public function __construct(private InboxesApi $inboxes, private DriverRunStore $runs) {}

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
        $inboxId = Str::before($request->subject, ':');
        $changeId = Str::after($request->subject, ':');
        $inbox = $this->inboxes->shownInboxOf($request->actor, $inboxId);

        return $inbox->flatMap(fn (Inbox $shown): Option => $this->runs->fileChangeOf(InboxSubject::of($shown->id), $changeId))
            ->map(static fn (DriverRunFileChangeResource $change): MenuData => self::ofChange($request->subject, $change));
    }

    /**
     * The mark of the menu of a change in the chat.
     */
    public static function markOf(string $inboxId, string $changeId): string
    {
        return self::KEY.'/'.$inboxId.':'.$changeId;
    }

    /**
     * The label that shows all lines of the change.
     */
    public static function showAllLabel(DriverRunFileChangeResource $change): string
    {
        return __('chat.changed_file_menu.show_all', ['length' => count($change->entries)]);
    }

    /**
     * The label that shows fewer lines again.
     */
    public static function showFewerLabel(): string
    {
        return __('chat.changed_file_menu.show_fewer');
    }

    /**
     * Whether the change has more lines than show while it is collapsed.
     */
    public static function isLong(DriverRunFileChangeResource $change): bool
    {
        return count($change->entries) > self::SHOWN_LINES;
    }

    /**
     * The menu of the change.
     */
    private static function ofChange(string $subject, DriverRunFileChangeResource $change): MenuData
    {
        $copy = MenuItemData::action('copy-path', __('chat.changed_file_menu.copy_path'), CopyTextMenuActionData::from(['text' => $change->path]), Icon::Copy);

        return MenuData::forSubject(self::KEY, $subject, [
            MenuGroupData::items('file', [$copy, ...self::expansionOf($subject, $change)]),
        ]);
    }

    /**
     * Show all lines while collapsed and Show fewer lines while expanded, for a change with more lines than show.
     *
     * @param  string  $subject
     * @param  DriverRunFileChangeResource  $change
     * @return list<MenuItemData>
     */
    private static function expansionOf(string $subject, DriverRunFileChangeResource $change): array
    {
        if (! self::isLong($change)) {
            return [];
        }

        $expand = SetExpandedMenuActionData::from(['subject' => $subject, 'isExpanded' => true]);
        $collapse = SetExpandedMenuActionData::from(['subject' => $subject, 'isExpanded' => false]);

        return [
            MenuItemData::action('show-all', self::showAllLabel($change), $expand)->whenCollapsed(),
            MenuItemData::action('show-fewer', self::showFewerLabel(), $collapse)->whenExpanded(),
        ];
    }
}
