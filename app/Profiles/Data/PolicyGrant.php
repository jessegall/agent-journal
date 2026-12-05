<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use App\Access\Contracts\Policy;
use App\Access\StoredPolicyGrant;
use App\Agents\Enums\AccessType;
use App\Profiles\Casts\PolicyNameCast;
use App\Profiles\Transformers\PolicyNameTransformer;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One access a profile grants on one policy. The pair is the identity, and a stored grant is exactly its two keys,
 * the policy kept by its name without the namespace so a class moved to another folder keeps its grants.
 */
#[TypeScript]
#[MapName(SnakeCaseMapper::class)]
final class PolicyGrant extends Data
{
    /**
     * @param  class-string<Policy>  $policy
     */
    public function __construct(
        #[WithCast(PolicyNameCast::class), WithTransformer(PolicyNameTransformer::class)]
        public readonly string $policy,
        public readonly AccessType $access,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        return StoredPolicyGrant::fields($properties);
    }

    /**
     * @param  class-string<Policy>  $policy
     */
    public function isFor(string $policy, AccessType $access): bool
    {
        return $this->policy === $policy && $this->access === $access;
    }
}
