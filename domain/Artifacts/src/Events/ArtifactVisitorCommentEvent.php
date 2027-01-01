<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use App\Engine\Records\Attributes\RecordScoped;
use Domain\Artifacts\Models\Artifact;

/**
 * The comments visitors wrote on an artifact changed.
 */
#[RecordScoped]
#[PlacedIn(Artifact::class, 'artifactId')]
interface ArtifactVisitorCommentEvent extends BusMessage {}
