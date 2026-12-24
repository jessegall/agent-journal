<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Enums\Icon;

/**
 * What an automation waits for.
 */
enum TriggerType: string
{
    use ComparesSelf;

    case Time = 'time';
    case Said = 'said';
    case Event = 'event';
    case Check = 'check';

    /**
     * Whether it can wait for what happens in another chat than its own.
     */
    public function listensInChats(): bool
    {
        return $this->isOneOf(self::Said, self::Event);
    }

    /**
     * The icon of an automation that waits for it.
     */
    public function icon(): Icon
    {
        return match ($this) {
            self::Time => Icon::Clock,
            self::Said => Icon::Speech,
            self::Event => Icon::Effort,
            self::Check => Icon::Terminal,
        };
    }
}
