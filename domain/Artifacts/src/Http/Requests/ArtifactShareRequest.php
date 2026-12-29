<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the review of a version before it is shared.
 */
#[Scoped]
final class ArtifactShareRequest extends ArtifactVersionRequest {}
