<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Resources;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Enums\SignInStatus;
use App\Deprecated\Drivers\DriverKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A sign in attempt as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SignInAttemptResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly DriverKey $driver,
        public readonly SignInMethod $method,
        #[Ulid]
        public readonly string|null $accountId,
        public readonly SignInStatus $status,
        public readonly string|null $address,
        public readonly string|null $code,
        public readonly string|null $refusal,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable $createdAt,
        public readonly CarbonImmutable $updatedAt,
    ) {}
}
