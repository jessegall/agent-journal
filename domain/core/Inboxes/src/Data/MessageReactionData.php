<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use Domain\Core\Inboxes\Enums\Reaction;
use Spatie\LaravelData\Data;

/**
 * The reaction to add to a message or take from it.
 */
final class MessageReactionData extends Data
{
    public function __construct(
        public readonly Reaction $reaction,
    ) {}

    /**
     * The reaction the emoji names.
     */
    public static function ofEmoji(string $emoji): self
    {
        return new self(Reaction::from($emoji));
    }
}
