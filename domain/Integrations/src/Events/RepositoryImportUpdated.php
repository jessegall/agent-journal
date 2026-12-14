<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use Domain\Integrations\Enums\RepositoryImportStatus;
use PhpOption\Option;

/**
 * A repository import changed; it carries what a project made from the clone is made with.
 */
final readonly class RepositoryImportUpdated implements RepositoryImportEvent
{
    /**
     * @param  string  $importId
     * @param  int  $number
     * @param  string  $actorId
     * @param  RepositoryImportStatus  $status
     * @param  string  $repository
     * @param  string  $folder
     * @param  Option<string>  $projectId
     */
    public function __construct(
        public string $importId,
        public int $number,
        public string $actorId,
        public RepositoryImportStatus $status,
        public string $repository,
        public string $folder,
        public Option $projectId,
    ) {}
}
