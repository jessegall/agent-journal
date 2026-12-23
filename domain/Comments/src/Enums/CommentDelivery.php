<?php

declare(strict_types=1);

namespace Domain\Comments\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Domain\Comments\Resources\CommentReceiptResource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far a comment has come at the agent that was notified of it.
 */
#[TypeScript]
enum CommentDelivery: string
{
    use ComparesSelf;

    /**
     * The agent is offline and reads it once it works again.
     */
    case Waiting = 'waiting';

    /**
     * The agent gets it at its next step.
     */
    case Delivered = 'delivered';

    /**
     * It was put before the agent.
     */
    case Read = 'read';

    /**
     * How far the comment came by its receipt, given whether the agent is away.
     */
    public static function of(CommentReceiptResource $receipt, bool $isAway): self
    {
        if ($receipt->firstReadAt->isDefined()) {
            return self::Read;
        }

        if ($isAway) {
            return self::Waiting;
        }

        return self::Delivered;
    }
}
