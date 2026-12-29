<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Domain\Artifacts\Support\ReleaseLabel;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The title and captions a person gives a copy under review.
 */
#[Scoped]
final class RelabelReleaseRequest extends ArtifactRequest
{
    /**
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        $words = ['required', 'string', 'max:'.ReleaseLabel::CHARACTER_LIMIT];

        return [
            'title' => $words,
            'captions' => ['required', 'array', 'list', 'max:60'],
            'captions.*' => $words,
        ];
    }
}
