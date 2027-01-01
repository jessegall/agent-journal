<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\StateTone;

/**
 * How a chat shared with another journal stands, as its line shows it.
 */
enum SharedChatState: string
{
    use ComparesSelf;

    case Ended = 'ended';

    case Connected = 'connected';

    case Offline = 'offline';

    /**
     * The colour the state is shown in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Ended => StateTone::Waiting,
            self::Connected => StateTone::Good,
            self::Offline => StateTone::Warn,
        };
    }
}
