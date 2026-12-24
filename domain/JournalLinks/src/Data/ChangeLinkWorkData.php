<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\CommandData;

/**
 * Whether the agents here may work for what is asked in a chat with another journal, or only talk.
 */
final class ChangeLinkWorkData extends CommandData
{
    public function __construct(public readonly bool $mayWork) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(bool $mayWork): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
