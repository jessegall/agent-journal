<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;

/**
 * The server a service answers at, with the port when that is not the usual one, and what a user reads for the service.
 */
final class ServiceServer extends JournalDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $host,
    ) {}

    /**
     * A server that goes by its address.
     */
    public static function at(string $host): self
    {
        return new self($host, $host);
    }
}
