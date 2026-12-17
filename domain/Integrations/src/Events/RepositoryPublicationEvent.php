<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to the publication of a project to a new repository.
 */
interface RepositoryPublicationEvent extends BusMessage
{
    public string $publicationId { get; }

    public string $projectId { get; }
}
