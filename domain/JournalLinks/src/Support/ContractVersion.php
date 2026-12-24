<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\JournalLinks\Enums\LinkChangeKind;
use Domain\JournalLinks\Http\ContractRefused;

/**
 * Which versions of the contract between two journals this one speaks, and which kinds of change it knows.
 */
final class ContractVersion
{
    /**
     * The main versions this journal speaks.
     *
     * @var list<int>
     */
    public const array SPOKEN = [1];

    /**
     * Said between the kinds of change by a journal that takes the files of a message; one that does not is told their
     * names in its text.
     */
    public const string FILES = 'message.files';

    /**
     * The kinds of change this journal understands.
     *
     * @var list<string>
     */
    public const array KNOWN_KINDS = [
        LinkChangeKind::Written->value,
        LinkChangeKind::Deleted->value,
        LinkChangeKind::ReactionAdded->value,
        LinkChangeKind::ReactionRemoved->value,
        LinkChangeKind::Read->value,
        LinkChangeKind::Ended->value,
        self::FILES,
    ];

    /**
     * Refuses a journal that speaks no version this one does.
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
