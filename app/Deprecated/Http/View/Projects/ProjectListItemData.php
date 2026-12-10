<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Projects;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;

/**
 * How a project shows in every list, menu and dropdown: its folder icon, its name and the folder it is linked to.
 *
 * @deprecated
 */
final class ProjectListItemData extends ListPageItemData
{
    public const string NO_FOLDER = 'No folder';

    public static function fromFolder(
        string $id,
        string $label,
        string|null $path = null,
        string|null $href = null,
    ): self {
        if ($path === null) {
            return new self($id, $label, self::NO_FOLDER, $href, Icon::Project);
        }

        return new self($id, $label, $path, $href, Icon::Connections);
    }
}
