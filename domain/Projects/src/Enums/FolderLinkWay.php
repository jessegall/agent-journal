<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Enums\Icon;

/**
 * A way to link a folder on the user's machine to a project: pick it through the system bridge, or run one command in it.
 */
enum FolderLinkWay: string
{
    use ComparesSelf;
    case Picker = 'picker';
    case Command = 'command';

    /**
     * The icon of the way's card.
     */
    public function icon(): Icon
    {
        return match ($this) {
            self::Picker => Icon::Project,
            self::Command => Icon::Terminal,
        };
    }

    /**
     * The title of the way's card.
     */
    public function title(): string
    {
        return match ($this) {
            self::Picker => __('projects.pages.setups.folder.options.title.choose_a_folder'),
            self::Command => __('projects.pages.setups.folder.options.title.run_one_command'),
        };
    }

    /**
     * The line under the title of the way's card.
     */
    public function line(): string
    {
        return match ($this) {
            self::Picker => __('projects.pages.setups.folder.options.line.pick_your_projects'),
            self::Command => __('projects.pages.setups.folder.options.line.run_one_command'),
        };
    }
}
