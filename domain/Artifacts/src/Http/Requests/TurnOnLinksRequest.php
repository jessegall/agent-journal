<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The press that turns links on.
 */
#[Scoped]
final class TurnOnLinksRequest extends ArtifactRequest {}
