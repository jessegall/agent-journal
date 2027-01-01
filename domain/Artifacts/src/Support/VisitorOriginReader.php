<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\ActorOriginSource;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Artifacts\Models\ArtifactVisitor;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Shows the rest of the journal which actors are visitors of a public link, from outside this journal.
 */
final readonly class VisitorOriginReader implements ActorOriginSource
{
    public function __construct(private VisitorCache $visitors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function originsOf(array $actorIds): array
    {
        if (! $this->visitors->hasVisitors()) {
            return [];
        }

        return ArtifactVisitor::query()->forActorIds($actorIds)->get()->mapWithKeys(self::originByActor(...))->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsFromElsewhere(): array
    {
        if (! $this->visitors->hasVisitors()) {
            return [];
        }

        return ArtifactVisitor::query()->textsOf('actor_id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isAnyFromElsewhere(): bool
    {
        return $this->visitors->hasVisitors();
    }

    /**
     * Where the visitor comes from, by the id of its actor; it takes part in its chat alone.
     *
     * @param  ArtifactVisitor  $visitor
     * @return array<string, ActorOrigin>
     */
    private static function originByActor(ArtifactVisitor $visitor): array
    {
        $place = RecordReference::to(Inbox::class, $visitor->inbox_id);
        $origin = new ActorOrigin(__('artifacts.visitor_comment.origin'), false, new Some($place));

        return [$visitor->actor_id => $origin];
    }
}
