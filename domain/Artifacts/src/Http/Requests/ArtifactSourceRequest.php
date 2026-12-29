<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the source of a version.
 */
#[Scoped]
final class ArtifactSourceRequest extends ArtifactVersionRequest
{
    /**
     * The number of the file the query names, from 1; the first when it names none.
     */
    public function fileNumber(): int
    {
        return max(1, $this->integer('file', 1));
    }
}
