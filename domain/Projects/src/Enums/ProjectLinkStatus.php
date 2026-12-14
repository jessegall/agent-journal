<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Data\ListPageItemData;
use App\Http\Enums\StateTone;

/**
 * Where a project's link to a folder stands: waiting for its script to report a folder, or linked to one.
 */
enum ProjectLinkStatus: string
{
    use ComparesSelf;
    case Waiting = 'waiting';
    case Reported = 'reported';
    case Linked = 'linked';

    /**
     * The word a project's reader names its link by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Waiting => __('projects.link_status.label.waiting_for_its'),
            self::Reported => __('projects.link_status.label.reported'),
            self::Linked => __('projects.link_status.label.linked'),
        };
    }

    /**
     * The tone a project's state badge shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Waiting, self::Reported => StateTone::Waiting,
            self::Linked => StateTone::Good,
        };
    }

    /**
     * The project's row with the mark of its link on its icon.
     */
    public function markOn(ListPageItemData $item): ListPageItemData
    {
        return match ($this) {
            self::Waiting, self::Reported => $item->withMark('busy', $this->label()),
            self::Linked => $item->withMark('done', $this->label()),
        };
    }
}
