<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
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
    public function __construct(private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        return $this->current->acting()
            ->map(static fn (Actor $actor): array => Artifact::query()->visibleTo($actor)->findMany($recordIds)->all())
            ->getOrElse([]);
    }
}
