<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use Domain\Core\Inboxes\Replies;
use Domain\Core\Inboxes\Replies\TaggedReplyText;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads the reply commands in the final words of an agent, each of which names the message it answers.
 */
#[Bind(Replies\TaggedReply::class)]
interface TaggedReply
{
    /**
     * The words before the first command that opens a line, and each answer after one; a command that is not written
     * exactly stays words of the part before it.
     */
    public function textOf(string $words): TaggedReplyText;
}
