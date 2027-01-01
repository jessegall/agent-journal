<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use App\Engine\Options\Option;
use Closure;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Enums\LinkLifetime;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Override;
use SensitiveParameter;

/**
 * What a person approves when they ask for a link.
 */
#[Scoped]
final class IssueLinkRequest extends ArtifactRequest
{
    private const string DIGEST = 'regex:/^[0-9a-f]{64}$/D';

    /**
     * @return array<string, list<string|Enum|Closure>>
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
            'passwordDigest' => ['sometimes', 'string', self::DIGEST],
            'plays' => ['sometimes', 'boolean'],
            'secret' => ['bail', 'sometimes', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/D', $this->matchesDigest(...)],
        ];
    }

    /**
     * Refuses a secret that is not the one the digest was made of.
     */
    private function matchesDigest(string $attribute, #[SensitiveParameter] string $secret, Closure $fail): void
    {
        $digest = $this->input('secretDigest');

        if (is_string($digest) && ! hash_equals($digest, hash('sha256', $secret))) {
            $fail(__('artifacts.link.refused.review_again'));
        }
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
            Option::fromValue($this->validated('passwordDigest')),
            Option::fromValue($this->validated('secret')),
            $this->boolean('plays'),
        );
    }
}
