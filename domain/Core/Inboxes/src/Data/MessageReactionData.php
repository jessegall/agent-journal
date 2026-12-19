<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\CommandData;
use Domain\Core\Inboxes\Enums\Reaction;

/**
 * The reaction to add to a message or take from it.
 */
final class MessageReactionData extends CommandData
{
    public function __construct(
        public readonly Reaction $reaction,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(Reaction $reaction): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
