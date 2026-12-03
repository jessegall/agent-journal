<?php

declare(strict_types=1);

namespace App\Records\Resources;

use App\Records\Enums\ClaimBasis;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A claim authorization as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ClaimAuthorizationResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ClaimBasis $basisType,
        #[Ulid]
        public readonly string|null $inboxMemberId,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
