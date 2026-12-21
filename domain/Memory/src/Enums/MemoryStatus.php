<?php

declare(strict_types=1);

namespace Domain\Memory\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;

/**
 * The status of a memory.
 */
enum MemoryStatus: string
{
    use ComparesSelf;
    use StaysEnded;

    case Active = 'active';
    case Faded = 'faded';
    case Permanent = 'permanent';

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
     * Whether the memory has ended.
     */
    public function isEnded(): bool
    {
        return false;
    }
}
