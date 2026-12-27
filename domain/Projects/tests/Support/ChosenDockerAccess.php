<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Contracts\DockerAccess;
use Override;

/**
 * Lets the agents of a test use Docker, except those the test keeps out.
 */
final readonly class ChosenDockerAccess implements DockerAccess
{
    /**
     * @param  list<string>  $refusedIds  the actors kept out
     */
    public function __construct(private array $refusedIds = []) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allowsDocker(string $actorId): bool
    {
        return ! in_array($actorId, $this->refusedIds, true);
    }
}
