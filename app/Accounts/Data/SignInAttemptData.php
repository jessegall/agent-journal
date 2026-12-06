<?php

declare(strict_types=1);

namespace App\Accounts\Data;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Enums\SignInType;
use App\Accounts\Models\SignInAttempt;
use App\Drivers\DriverKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One sign-in as its owner sees it: its driver, the account it names, its state and deadline, the account it made or
 * renewed, whether that account lacks the provider's identity, whether a renewal waits for running agents, and the
 * provider's reason for a refusal. Never its folder, process or challenge.
 */
#[TypeScript]
final class SignInAttemptData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly DriverKey $driver,
        public readonly SignInMethod $method,
        public readonly SignInType $type,
        #[Ulid]
        public readonly string|null $accountId,
        #[Ulid]
        public readonly string|null $resultAccountId,
        public readonly SignInStatus $status,
        public readonly bool $isAwaitingSignIn,
        public readonly CarbonImmutable $expiresAt,
        public readonly string|null $refusal,
    ) {}

    public static function fromAttempt(SignInAttempt $attempt): self
    {
        $attemptResource = $attempt->asResource();

        return new self(
            $attemptResource->id,
            $attemptResource->driver,
            $attemptResource->method,
            $attempt->type,
            $attemptResource->accountId,
            $attempt->result_account_id,
            $attemptResource->status,
            $attemptResource->status->isAwaitingSignIn(),
            $attemptResource->expiresAt,
            $attemptResource->refusal,
        );
    }
}
