<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;

/**
 * Gives the name of the folder under .journal where a linked project keeps the journal's address and key.
 */
final readonly class ConnectionFolderResolver
{
    /**
     * The folder name used when the journal's address has no host.
     */
    private const string DEFAULT_FOLDER_NAME = 'journal';

    /**
     * The folder name for the journal at the address: its host, or journal without one.
     */
    public static function nameOf(string $journalAddress): string
    {
        $host = (string) parse_url($journalAddress, PHP_URL_HOST);
        $lowerHost = strtolower($host);
        $name = MatchRemover::remove('/[^a-z0-9.-]/', $lowerHost);

        if (Option::fromValue($name)->isEmpty()) {
            return self::DEFAULT_FOLDER_NAME;
        }

        return $name;
    }
}
