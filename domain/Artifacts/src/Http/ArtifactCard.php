<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Events\RecordShareEvent;
use Domain\Artifacts\Data\ArtifactCardData;
use Domain\Artifacts\Events\ArtifactEvent;
use Domain\Artifacts\Models\Artifact;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Override;

/**
 * The card of an artifact, only for the artifacts whoever acts now may read.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[ReloadSignal(ArtifactEvent::class, RecordShareEvent::class)]
#[CardOf(Artifact::class, ArtifactCardData::class, isOfferedForDock: true)]
final readonly class ArtifactCard extends RecordCard
{
    public function __construct(private CurrentActor $current, private UserPermissions $permissions) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        return $this->current->acting()
            ->map(fn (Actor $actor): array => $this->shownTo($actor, $recordIds))
            ->getOrElse([]);
    }

    /**
     * The artifacts among the ids the actor may read.
     *
     * @param  Actor  $actor
     * @param  list<string>  $recordIds
     * @return list<Artifact>
     */
    private function shownTo(Actor $actor, array $recordIds): array
    {
        $artifacts = Artifact::query();

        $this->permissions->limitToViewer($artifacts, Artifact::class, $actor);

        return $artifacts->findMany($recordIds)->values()->all();
    }
}
