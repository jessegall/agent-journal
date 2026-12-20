<?php

declare(strict_types=1);

namespace App\Engine\Http;

use Illuminate\Process\Factory;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;
use Override;

/**
 * Looks up the addresses a host name leads to with the system's own lookup, for a few seconds at most; a name that cannot
 * be looked up in time has none.
 */
final readonly class DnsHostResolver implements Contracts\DnsHostResolver
{
    /**
     * The most seconds a lookup takes.
     */
    private const int SECONDS_LIMIT = 5;

    public function __construct(private Factory $processes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addressesOf(string $host): array
    {
        $command = ['timeout', (string) self::SECONDS_LIMIT, 'getent', 'ahosts', $host];
        $printed = $this->processes->newPendingProcess()->run($command)->output();

        return new Stringable($printed)->explode("\n")->map(self::addressOn(...))->filter()->unique()->values()->all();
    }

    /**
     * The address a line of the printed list starts with.
     */
    private static function addressOn(string $line): string
    {
        return Str::before($line, ' ');
    }
}
