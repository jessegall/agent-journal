<?php

declare(strict_types=1);

namespace Tests\Screens\JournalWalk;

use App\Engine\Data\JournalData;

/**
 * A request the command made, as the relay wrote it to a file for the test.
 */
final class RelayedRequest extends JournalData
{
    /**
     * @param  string  $method
     * @param  string  $address
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $fields
     * @param  array<string, string>  $files  where each uploaded file stands, by its field
     * @param  string  $body
     */
    public function __construct(
        public readonly string $method,
        public readonly string $address,
        public readonly array $headers,
        public readonly array $fields,
        public readonly array $files,
        public readonly string $body,
    ) {}
}
