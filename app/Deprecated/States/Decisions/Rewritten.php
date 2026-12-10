<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions;

use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\States\Contracts\Reply;

/**
 * The shell line to run instead of the one the agent wrote; the Processes parser reads it again.
 *
 * @deprecated
 */
final readonly class Rewritten implements Reply
{
    public function __construct(public string $line) {}

    public function type(): ReplyType
    {
        return ReplyType::Rewrite;
    }
}
