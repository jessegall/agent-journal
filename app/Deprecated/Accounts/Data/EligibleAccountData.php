<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use App\Deprecated\Sessions\Enums\StartUnavailableReason;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An account the owner may choose for a start of one driver, with no sign-in detail: its label, whether it can start
 * now and why not, the sign-in revision the owner reviews and whether new starts use it by default.
 *
 * @deprecated
 */
#[TypeScript]
final class EligibleAccountData extends Data
{
    /**
     * @param  bool  $isStartDefault  Whether new agents start on this account, and the model and effort they run there.
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
        public readonly StartUnavailableReason|null $unavailableReason,
        public readonly string|null $unavailableSentence,
        public readonly string|null $expiresAt,
        public readonly int $signInRevision,
        public readonly bool $isDefault,
        public readonly bool $isStartDefault,
        public readonly string $startModel,
        public readonly string $startEffort,
    ) {}
}
