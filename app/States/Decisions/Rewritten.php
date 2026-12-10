<?php

declare(strict_types=1);

namespace App\States\Decisions;

use App\Drivers\Hooks\Enums\ReplyType;
use App\States\Contracts\Reply;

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
