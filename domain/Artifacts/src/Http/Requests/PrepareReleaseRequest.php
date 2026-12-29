<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The version a person wants to review.
 */
#[Scoped]
final class PrepareReleaseRequest extends ArtifactRequest
{
    /**
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'replaces' => ['sometimes', 'string'],
        ];
    }
}
