<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * A project is to be published to a new repository.
 */
final readonly class RepositoryPublicationCreated implements RepositoryPublicationEvent
{
    public function __construct(
        public string $publicationId,
        public string $projectId,
    ) {}
}
