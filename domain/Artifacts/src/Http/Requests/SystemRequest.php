<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a tab of a design system; not found for any other artifact.
 */
#[Scoped]
class SystemRequest extends ArtifactRequest
{
    #[Override]
    public function record(): Artifact
    {
        $record = parent::record();

        abort_unless($record->type->is(ArtifactType::System) && $record->version > 0, 404);

        return $record;
    }
}
