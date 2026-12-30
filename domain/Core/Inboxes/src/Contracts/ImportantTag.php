<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use Domain\Core\Inboxes\Replies;
use Illuminate\Container\Attributes\Bind;

/**
 * The line with which the writer of a text says that its reader has to see it, ![[Important]].
 */
#[Bind(Replies\ImportantTag::class)]
interface ImportantTag
{
    /**
     * Whether the text holds the tag outside a block of code, and something to see beside it.
     */
    public function isIn(string $text): bool;

    /**
     * Whether the text is the tag and nothing else.
     */
    public function isAlone(string $text): bool;

    /**
     * The text without the tag.
     */
    public function without(string $text): string;
}
