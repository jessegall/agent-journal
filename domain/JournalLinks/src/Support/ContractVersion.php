<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\JournalLinks\Enums\LinkChangeType;
use Domain\JournalLinks\Http\ContractRefused;

/**
 * Which versions of the contract between two journals this one has, and which types of change it takes.
 */
final class ContractVersion
{
    /**
     * The main versions this journal has.
     *
     * @var list<int>
     */
    public const array SPOKEN = [1];

    /**
     * Sent between the types of change by a journal that takes the files of a message; one that does not gets their
     * names in its text.
     */
    public const string FILES = 'message.files';

    /**
     * The types of change this journal takes.
     *
     * @var list<string>
     */
    public const array KNOWN_TYPES = [
        LinkChangeType::Written->value,
        LinkChangeType::Deleted->value,
        LinkChangeType::ReactionAdded->value,
        LinkChangeType::ReactionRemoved->value,
        LinkChangeType::Read->value,
        LinkChangeType::Ended->value,
        self::FILES,
    ];

    /**
     * Refuses a journal that has no version in common with this one.
     */
    public static function assertShared(mixed $spoken): void
    {
        foreach (self::SPOKEN as $version) {
            if (is_array($spoken) && in_array($version, $spoken, true)) {
                return;
            }
        }

        throw ContractRefused::noSharedVersion();
    }
}
