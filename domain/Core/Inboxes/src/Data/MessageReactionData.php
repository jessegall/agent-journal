<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\JournalData;
use Domain\Core\Inboxes\Enums\Reaction;

/**
 * The reaction to add to a message or take from it.
 */
final class MessageReactionData extends JournalData
{
    public function __construct(
        public readonly Reaction $reaction,
    ) {}

    /**
     * The value with only its reaction given.
     */
    public static function fromReaction(Reaction $reaction): self
    {
        return self::from(['reaction' => $reaction]);
    }
}
