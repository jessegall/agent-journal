<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use Domain\Integrations\Enums\RepositoryPublicationStatus;

/**
 * The publication of a project came further, or failed.
 */
final readonly class RepositoryPublicationUpdated implements RepositoryPublicationEvent
{
    public function __construct(
        public string $publicationId,
        public string $projectId,
        public RepositoryPublicationStatus $status,
    ) {}
}
