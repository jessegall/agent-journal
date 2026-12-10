<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Enums\SignInStatus;
use App\Deprecated\Accounts\Enums\SignInType;
use App\Deprecated\Accounts\Models\SignInAttempt;
use App\Deprecated\Accounts\Resources\SignInAttemptResource;
use App\Deprecated\Drivers\DriverKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One sign-in as its owner sees it: its driver, the account it names, its state and deadline, the account it made or
 * renewed, whether that account lacks the provider's identity, whether a renewal waits for running agents, and the
 * provider's reason for a refusal. Never its folder, process or challenge.
 *
 * @deprecated
 */
#[TypeScript]
final class SignInAttemptData extends Data
{
    #[Computed, Ulid]
    public string $id {
        get => $this->attempt->id;
    }

    #[Computed]
    public DriverKey $driver {
        get => $this->attempt->driver;
    }

    #[Computed]
    public SignInMethod $method {
        get => $this->attempt->method;
    }

    #[Computed, Ulid]
    public string|null $accountId {
        get => $this->attempt->accountId;
    }

    #[Computed]
    public SignInStatus $status {
        get => $this->attempt->status;
    }

    #[Computed]
    public CarbonImmutable $expiresAt {
        get => $this->attempt->expiresAt;
    }

    #[Computed]
    public string|null $refusal {
        get => $this->attempt->refusal;
    }

    public function __construct(
        #[Hidden]
        public readonly SignInAttemptResource $attempt,
        public readonly SignInType $type,
        #[Ulid]
        public readonly string|null $resultAccountId,
        public readonly bool $isAwaitingSignIn,
    ) {}

    public static function fromAttempt(SignInAttempt $attempt): self
    {
        $attemptResource = $attempt->asResource();

        return new self(
            $attemptResource,
            $attempt->type,
            $attempt->result_account_id,
            $attemptResource->status->isAwaitingSignIn(),
        );
    }
}
