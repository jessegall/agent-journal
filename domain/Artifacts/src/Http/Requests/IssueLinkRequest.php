<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Enums\LinkLifetime;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Override;

/**
 * What a person approves when they ask for a link.
 */
#[Scoped]
final class IssueLinkRequest extends ArtifactRequest
{
    private const string DIGEST = 'regex:/^[0-9a-f]{64}$/D';

    /**
     * @return array<string, list<string|Enum>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            'releaseId' => ['required', 'ulid'],
            'manifestHash' => ['required', 'string', self::DIGEST],
            'secretDigest' => ['required', 'string', self::DIGEST],
            'lifetime' => ['required', 'integer', Rule::enum(LinkLifetime::class)],
            'generation' => ['required', 'integer', 'min:0'],
            'operationId' => ['required', 'uuid'],
        ];
    }

    /**
     * What was approved.
     */
    public function issue(): LinkIssue
    {
        return new LinkIssue(
            $this->string('releaseId')->toString(),
            $this->string('manifestHash')->toString(),
            $this->string('secretDigest')->toString(),
            LinkLifetime::from($this->integer('lifetime')),
            $this->integer('generation'),
            $this->string('operationId')->lower()->toString(),
        );
    }
}
