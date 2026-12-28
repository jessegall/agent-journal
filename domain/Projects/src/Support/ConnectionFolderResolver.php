<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;

/**
 * Gives the names a journal may take for its folder under .journal, where a linked project keeps its address and key.
 */
final readonly class ConnectionFolderResolver
{
    /**
     * The folder name used when the journal's address has no host.
     */
    private const string DEFAULT_FOLDER_NAME = 'journal';

    /**
     * The names, the first free one to take: the host of the address, then with its port behind it for a second journal of
     * that machine, and last with the id of the installation, which no other journal has.
     *
     * @param  string  $journalAddress
     * @param  string  $installationId
     * @return list<string>
     */
    public static function namesOf(string $journalAddress, string $installationId): array
    {
        $host = self::hostOf($journalAddress);
        $port = parse_url($journalAddress, PHP_URL_PORT);
        $names = ["{$host}-{$installationId}"];

        if (is_int($port)) {
            array_unshift($names, "{$host}-{$port}");
        }

        return [$host, ...$names];
    }

    /**
     * The host of the address as the name of a folder, or journal without one.
     */
    private static function hostOf(string $journalAddress): string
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
