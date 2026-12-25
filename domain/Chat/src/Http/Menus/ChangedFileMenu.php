<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use Domain\Chat\Http\Menus\Actions\SetExpandedMenuActionData;
use Domain\Chat\Policies\ChatPolicy;
use Override;

/**
 * The menu of a changed file, which can copy its path or show or hide its changes.
 *
 * @extends ChatItemMenu<DriverRunFileChangeResource>
 */
#[ContextMenu(self::KEY)]
final readonly class ChangedFileMenu extends ChatItemMenu
{
    public const string KEY = 'chat.changed-file';

    public function __construct(ChatPolicy $policy, private DriverRunStore $runs)
    {
        parent::__construct($policy);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemOf(string $chatSubject, string $itemKey): Option
    {
        return $this->runs->fileChangeOf(DriverRunFilters::bySubjects($chatSubject), $itemKey);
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
            MenuGroupData::items('file', [$copy, ...self::expansionOf($subject)]),
        ]);
    }

    /**
     * The actions to open and close the file's changes.
     *
     * @param  string  $subject
     * @return list<MenuItemData>
     */
    private static function expansionOf(string $subject): array
    {
        $expand = SetExpandedMenuActionData::from([
            'subject' => $subject,
            'isExpanded' => true,
        ]);

        $collapse = SetExpandedMenuActionData::from(['subject' => $subject]);

        return [
            MenuItemData::action('show-changes', __('chat.changed_file_menu.show_changes'), $expand)->whenCollapsed(),
            MenuItemData::action('hide-changes', __('chat.changed_file_menu.hide_changes'), $collapse)->whenExpanded(),
        ];
    }
}
