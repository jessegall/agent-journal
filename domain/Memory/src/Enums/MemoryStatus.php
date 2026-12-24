<?php

declare(strict_types=1);

namespace Domain\Memory\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Data\ListItemGroupData;
use App\Http\Pages\Contracts\ListedStatus;
use Override;

/**
 * The status of a memory.
 */
enum MemoryStatus: string implements ListedStatus
{
    use ComparesSelf;
    use StaysEnded;

    case Active = 'active';
    case Faded = 'faded';
    case Permanent = 'permanent';

    /**
     * The statuses in the order their groups stand.
     */
    private const array GROUP_ORDER = [self::Permanent, self::Active, self::Faded];

    /**
     * The status as the reader shows it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Active => __('memory.status.label.active'),
            self::Faded => __('memory.status.label.faded'),
            self::Permanent => __('memory.status.label.permanent'),
        };
    }

    /**
     * The group a memory of the status stands in, the faded ones folded.
     */
    #[Override]
    public function group(): ListItemGroupData
    {
        return ListItemGroupData::ofStatus($this, $this->label(), self::GROUP_ORDER, $this->is(self::Faded));
    }

    /**
     * Whether the memory has ended.
     */
    public function isEnded(): bool
    {
        return false;
    }
}
