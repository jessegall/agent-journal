<?php

declare(strict_types=1);

namespace App\Accounts\Resources;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Enums\SignInType;
use App\Accounts\Models\SignInAttempt;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One sign-in as its owner sees it: its driver, the account it names, its state and deadline, the account it made or
 * renewed, whether that account lacks the provider's identity, whether a renewal waits for running agents, and the
 * provider's reason for a refusal. Never its folder, process or challenge.
 */
#[TypeScript]
final class SignInAttemptData extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $driver,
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
        return new self(
            $attempt->id,
            $attempt->driver,
            $attempt->method,
            $attempt->type,
            $attempt->account_id,
            $attempt->result_account_id,
            $attempt->status,
            $attempt->status->isAwaitingSignIn(),
            $attempt->expires_at,
            $attempt->refusal,
        );
    }
}
