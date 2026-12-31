<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Artifacts\Models\Artifact;

/**
 * The link of an artifact was made, replaced or ended.
 */
#[PlacedIn(Artifact::class, 'artifactId')]
#[PlacedIn(property: 'actorId', type: 'actor')]
interface ArtifactLinkEvent extends BusMessage {}
