<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Artifacts\Models\Artifact;

/**
 * Something changed what an artifact is called, holds or offers, which finishing its screens does not.
 */
#[PlacedIn(Artifact::class, 'artifactId')]
#[PlacedIn(property: 'actorId', type: 'actor')]
interface ArtifactHeaderEvent extends ArtifactEvent {}
