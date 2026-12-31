<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The artifact a link of a playing design names.
 */
#[Scoped]
final class FollowPlayLinkRequest extends ArtifactRequest
{
    /**
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return ['target' => ['required', 'ulid']];
    }
}
