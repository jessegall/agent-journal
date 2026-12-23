<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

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
     * The kinds of change this journal understands: none yet, so nothing is sent to it.
     *
     * @var list<string>
     */
    public const array KNOWN_KINDS = [];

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
