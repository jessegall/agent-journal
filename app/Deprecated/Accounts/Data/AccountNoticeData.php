<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use App\Deprecated\Accounts\Enums\AccountNoticeReason;
use App\Deprecated\Drivers\DriverKey;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One open notice about a driver's accounts: the driver, the safe reason, how often and since when.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountNoticeData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly DriverKey $driver,
        public readonly AccountNoticeReason $reason,
        public readonly int $times,
        public readonly string $since,
    ) {}
}
