<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one artifact.
 */
#[Scoped]
class ArtifactRequest extends RecordRequest
{
    /**
     * The artifact the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Artifact
    {
        return once(fn (): Artifact => Artifact::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the artifact's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'artifact';
    }
}
