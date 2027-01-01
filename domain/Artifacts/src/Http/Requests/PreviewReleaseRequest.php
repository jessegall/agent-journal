<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The copy a person previews and the digest of the key its tab opens it with.
 */
#[Scoped]
final class PreviewReleaseRequest extends ArtifactRequest
{
    /**
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            'releaseId' => ['required', 'string'],
            'previewDigest' => ['required', 'string', 'regex:/^[0-9a-f]{64}$/'],
        ];
    }
}
