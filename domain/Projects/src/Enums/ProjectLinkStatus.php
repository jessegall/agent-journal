<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;

/**
 * Where a project's link to a folder stands: waiting for its script to report a folder, or linked to one.
 */
enum ProjectLinkStatus: string
{
    use ComparesSelf;
    case Waiting = 'waiting';
    case Linked = 'linked';

    /**
     * The word a project's reader names its link by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Waiting => __('projects.link_status.label.waiting_for_its'),
            self::Linked => __('projects.link_status.label.linked'),
        };
    }

    /**
     * The tone a project's state badge shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Waiting => StateTone::Waiting,
            self::Linked => StateTone::Good,
        };
    }

    /**
     * The project's item with the icon of a machine, which waits while no folder is linked yet.
     */
    public function showOn(ListPageItemData $item): ListPageItemData
    {
        return match ($this) {
            self::Waiting => $item->withIcon(Icon::Laptop)->withIconStatus(IconStatus::Waiting, $this->label()),
            self::Linked => $item->withIcon(Icon::Laptop),
        };
    }
}
