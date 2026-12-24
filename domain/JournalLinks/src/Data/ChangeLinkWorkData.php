<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\CommandData;

/**
 * Whether the agents here may work for what is requested in a chat with another journal, or only talk.
 */
final class ChangeLinkWorkData extends CommandData
{
    public function __construct(public readonly bool $isWorkAllowed) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(bool $isWorkAllowed): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
