<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Artifacts\Models\Artifact;

/**
 * An artifact got another newest version.
 */
#[PlacedIn(Artifact::class, 'artifactId')]
#[PlacedIn(property: 'actorId', type: 'actor')]
interface ArtifactVersionEvent extends BusMessage {}
