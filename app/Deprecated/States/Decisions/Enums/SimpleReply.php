<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions\Enums;

use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\States\Contracts\Reply;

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
