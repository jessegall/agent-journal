<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Domain\Artifacts\Models\Artifact;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Override;

/**
 * The request of a page about one version of an artifact.
 */
#[Scoped]
class ArtifactVersionRequest extends ArtifactRequest
{
    /**
     * The artifact the address names; not found when it, or the version, is not there.
     */
    #[Override]
    public function record(): Artifact
    {
        $artifact = parent::record();

        return once(function () use ($artifact): Artifact {
            if ($artifact->versionNumbered($this->versionNumber())->isEmpty()) {
                throw new ModelNotFoundException();
            }

            return $artifact;
        });
    }

    /**
     * The number of the version the address names.
     */
    #[Override]
    public function versionNumber(): int
    {
        return (int) $this->route('version');
    }
}
