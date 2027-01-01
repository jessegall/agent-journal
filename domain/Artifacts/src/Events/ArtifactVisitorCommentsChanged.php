<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use Override;

/**
 * The comments of visitors on an artifact, or whether its link takes them, changed.
 */
final readonly class ArtifactVisitorCommentsChanged implements
    ArtifactLinkEvent,
    ArtifactVisitorCommentEvent,
    ChoosesItsGroups
{
    /**
     * @param  string  $artifactId
     * @param  string  $actorId  the actor it belongs to
     * @param  bool  $hasCommentChanges  whether the comments themselves changed
     */
    public function __construct(
        public string $artifactId,
        public string $actorId,
        public bool $hasCommentChanges = true,
    ) {}

    #[Override]
    public function isInGroup(string $group): bool
    {
        return $group !== ArtifactVisitorCommentEvent::class || $this->hasCommentChanges;
    }
}
