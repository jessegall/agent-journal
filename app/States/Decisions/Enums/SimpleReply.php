<?php

declare(strict_types=1);

namespace App\States\Decisions\Enums;

use App\Drivers\Hooks\Enums\ReplyType;
use App\States\Contracts\Reply;

/**
 * @deprecated
 */
enum SimpleReply: string implements Reply
{
    case Delegate = 'delegate';
    case Allow = 'allow';

    public function type(): ReplyType
    {
        return match ($this) {
            self::Delegate => ReplyType::Delegate,
            self::Allow => ReplyType::Allow,
        };
    }
}
