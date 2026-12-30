<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Artifacts\Models\Artifact;
use Override;

/**
 * An artifact was deleted.
 */
final readonly class ArtifactDeleted implements ArtifactHeaderEvent, RecordDeletedEvent
{
    /**
     * @param  string  $artifactId
     * @param  int  $number
     * @param  string  $actorId  the actor it belonged to
     */
    public function __construct(public string $artifactId, public int $number, public string $actorId) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Artifact::class, $this->artifactId);
    }
}
