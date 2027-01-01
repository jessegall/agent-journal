<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\Option;
use App\Engine\Sharing\Dto\SharedLinkIssue;
use App\Engine\Sharing\Enums\ShareLifetime;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Override;
use SensitiveParameter;

/**
 * What a person approves when they ask for the public link of a record.
 */
#[Scoped]
final class IssueShareRequest extends RecordShareRequest
{
    private const string DIGEST = 'regex:/^[0-9a-f]{64}$/D';

    /**
     * @return array<string, list<string|Enum|Closure>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'copyId' => ['required', 'ulid'],
            'manifestHash' => ['required', 'string', self::DIGEST],
            'secretDigest' => ['required', 'string', self::DIGEST],
            'secret' => ['bail', 'required', 'string', 'regex:/^[A-Za-z0-9_-]{43}$/D', $this->matchesDigest(...)],
            'lifetime' => ['required', 'integer', Rule::enum(ShareLifetime::class)],
            'generation' => ['required', 'integer', 'min:0'],
            'operationId' => ['required', 'uuid'],
            'passwordDigest' => ['sometimes', 'string', self::DIGEST],
        ];
    }

    /**
     * What was approved.
     */
    public function issue(): SharedLinkIssue
    {
        return new SharedLinkIssue(
            $this->string('copyId')->toString(),
            $this->string('manifestHash')->toString(),
            $this->string('secretDigest')->toString(),
            $this->string('secret')->toString(),
            ShareLifetime::from($this->integer('lifetime')),
            $this->integer('generation'),
            $this->string('operationId')->lower()->toString(),
            Option::fromValue($this->validated('passwordDigest')),
        );
    }

    /**
     * Refuses a key that is not the one the digest was made of.
     */
    private function matchesDigest(string $attribute, #[SensitiveParameter] string $secret, Closure $fail): void
    {
        $digest = $this->input('secretDigest');

        if (is_string($digest) && ! hash_equals($digest, hash('sha256', $secret))) {
            $fail(__('core.share.refused.changed'));
        }
    }
}
