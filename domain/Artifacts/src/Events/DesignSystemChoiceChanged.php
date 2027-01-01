<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

/**
 * Where a design system is chosen, the version in use there or the yes to its rules changed.
 */
final readonly class DesignSystemChoiceChanged implements ArtifactChoiceEvent, ArtifactHeaderEvent
{
    /**
     * @param  string  $artifactId
     * @param  int  $number
     * @param  string  $actorId  the actor the design system belongs to
     */
    public function __construct(public string $artifactId, public int $number, public string $actorId) {}
}
