<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\SweepArtifactLinks;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Ends links whose time is over and lets go of reviews nobody approved.
 *
 * @extends ArtifactCommand<null>
 */
#[InternalCommand]
final readonly class SweepArtifactLinksCommand extends ArtifactCommand {}
