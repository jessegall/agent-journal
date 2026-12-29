<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The worker of a build: the secret it made for its attempt, and the release of the catalogue it runs under.
 */
final class BuildWorker extends JournalDto
{
    /**
     * @param  string  $secret
     * @param  string  $release
     * @param  Option<string>  $connection  the name of its connection to the database, which a claim keeps
     */
    public function __construct(
        public readonly string $secret,
        public readonly string $release,
        public readonly Option $connection = new None(),
    ) {}

    /**
     * The hash an attempt keeps of the secret.
     */
    public function secretHash(): string
    {
        return hash('sha256', $this->secret);
    }
}
