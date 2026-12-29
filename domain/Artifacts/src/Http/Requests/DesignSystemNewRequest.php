<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the page that brings in a design system.
 */
#[Scoped]
final class DesignSystemNewRequest extends ArtifactRequest {}
