<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Enums\SignInReceiptStatus;
use App\Deprecated\Accounts\Enums\SignInStatus;
use App\Deprecated\Accounts\Enums\SignInType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The receipt of one sign-in start under the owner's request key: the attempt it started or rejoined, whether it adds
 * an account or renews one, the account it made, renewed or matched when the reader may read it, the method it
 * actually uses and its state now, also after it ended; or why it has none.
 *
 * @deprecated
 */
#[TypeScript]
final class SignInReceiptData extends Data
{
    public function __construct(
        public readonly SignInReceiptStatus $status,
        #[Ulid]
        public readonly string|null $attemptId = null,
        public readonly SignInType|null $type = null,
        #[Ulid]
        public readonly string|null $resultAccountId = null,
        public readonly SignInMethod|null $method = null,
        public readonly SignInStatus|null $signInStatus = null,
        public readonly string|null $refusal = null,
    ) {}

    public static function without(SignInReceiptStatus $status, string|null $refusal = null): self
    {
        return new self($status, null, null, null, null, null, $refusal);
    }
}
