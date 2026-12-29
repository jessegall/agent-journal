<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The link a person wants to end.
 */
#[Scoped]
final class EndLinkRequest extends ArtifactRequest
{
    /**
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return ['generation' => ['required', 'integer', 'min:1']];
    }
}
