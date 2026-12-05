<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\ListPageItemData;

/**
 * How a project shows in every list, menu and dropdown: its folder icon, its name and the folder it is linked to.
 */
final class ProjectListItem
{
    public const string NO_FOLDER = 'No folder';

    public static function of(
        string $id,
        string $label,
        string|null $folderPath,
        string|null $href = null,
    ): ListPageItemData {
        if ($folderPath === null) {
            return new ListPageItemData($id, $label, self::NO_FOLDER, $href, Icon::Project);
        }

        return new ListPageItemData($id, $label, $folderPath, $href, Icon::Connections);
    }
}
