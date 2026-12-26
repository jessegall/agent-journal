<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use Domain\Core\Inboxes\Dto\TaggedReplyText;
use Domain\Core\Inboxes\Replies;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads the reply commands in the final words of an agent, each of which names the message it answers.
 */
#[Bind(Replies\TaggedReply::class)]
interface TaggedReply
{
    /**
     * The words before the first command that opens a line, and each answer after one. The words after a command that
     * names no message belong to the part before it, without that command.
     */
    public function textOf(string $words): TaggedReplyText;
}
