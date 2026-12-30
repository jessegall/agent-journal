<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Artifacts\Models\Artifact;

/**
 * The screens of a version were made, given up or set to be made again.
 */
#[PlacedIn(Artifact::class, 'artifactId')]
#[PlacedIn(property: 'actorId', type: 'actor')]
interface ArtifactScreenEvent extends BusMessage {}
