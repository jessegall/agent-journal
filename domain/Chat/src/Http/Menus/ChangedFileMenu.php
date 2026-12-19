<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use Domain\Chat\Http\Menus\Actions\SetExpandedMenuActionData;
use Domain\Core\Inboxes\InboxesApi;
use Override;

/**
 * The menu of one file a chat's agent changed: Copy path, and Show all lines or Show fewer lines when it has more than a
 * few; none for a change in a chat the viewer is not shown.
 *
 * @extends ChatItemMenu<DriverRunFileChangeResource>
 */
final readonly class ChangedFileMenu extends ChatItemMenu
{
    /**
     * The key.
     */
    public const string KEY = 'chat.changed-file';

    /**
     * How many changed lines show while a file is collapsed.
     */
    public const int SHOWN_LINES = 5;

    public function __construct(InboxesApi $inboxes, private DriverRunStore $runs)
    {
        parent::__construct($inboxes);
    }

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
    protected function itemOf(string $chatSubject, string $itemKey): Option
    {
        return $this->runs->fileChangeOf($chatSubject, $itemKey);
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
     * {@inheritDoc}
     *
     * @param  string  $subject
     * @param  DriverRunFileChangeResource  $change
     * @return MenuData
     */
    #[Override]
    protected function menuOf(string $subject, object $change): MenuData
    {
        $copy = MenuItemData::action(
            'copy-path',
            __('chat.changed_file_menu.copy_path'),
            CopyTextMenuActionData::from(['text' => $change->path]),
            Icon::Copy,
        );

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

        $expand = SetExpandedMenuActionData::from([
            'subject' => $subject,
            'isExpanded' => true,
        ]);

        $collapse = SetExpandedMenuActionData::from([
            'subject' => $subject,
            'isExpanded' => false,
        ]);

        return [
            MenuItemData::action('show-all', self::showAllLabel($change), $expand)->whenCollapsed(),
            MenuItemData::action('show-fewer', self::showFewerLabel(), $collapse)->whenExpanded(),
        ];
    }
}
