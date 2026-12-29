<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the own bytes of one file of a copy under review.
 */
#[Scoped]
final class ReleaseFileRequest extends ArtifactRequest {}
