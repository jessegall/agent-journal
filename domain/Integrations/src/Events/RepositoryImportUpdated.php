<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A repository import changed; it carries what a project made from the clone is made with.
 */
final readonly class RepositoryImportUpdated implements RepositoryImportEvent
{
    /**
     * @param  string  $importId
     * @param  int  $number
     * @param  string  $actorId
     * @param  string  $repository
     * @param  Option<string>  $projectId
     */
    public function __construct(
        public string $importId,
        public int $number,
        public string $actorId,
        public string $repository,
        public Option $projectId = new None(),
    ) {}
}
