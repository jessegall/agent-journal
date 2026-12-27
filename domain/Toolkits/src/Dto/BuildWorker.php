<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;

/**
 * The worker of a build: the secret it made for its attempt, and the release of the catalogue it runs under.
 */
final class BuildWorker extends JournalDto
{
    public function __construct(
        public readonly string $secret,
        public readonly string $release,
    ) {}

    /**
     * The hash an attempt keeps of the secret.
     */
    public function secretHash(): string
    {
        return hash('sha256', $this->secret);
    }
}
