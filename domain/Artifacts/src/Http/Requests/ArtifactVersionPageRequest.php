<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class ArtifactVersionPageRequest extends ArtifactVersionRequest {}
