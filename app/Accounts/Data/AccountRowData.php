<?php

declare(strict_types=1);

namespace App\Accounts\Data;

use App\Accounts\Enums\AccountStatus;
use App\Accounts\Resources\AccountStartData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One saved account as its owner sees it: its name, driver, how it signs in, its state, the identity and workspace its
 * driver reported, whether new starts use it and with which model and effort, how many starts run on it, when it was
 * last checked and the usage its drivers reported. Never its folder or a credential.
 */
#[TypeScript]
final class AccountRowData extends Data
{
    /**
     * @param  list<AccountStartData>  $recentStarts
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $driver,
        public readonly string $label,
        public readonly int $nameRevision,
        public readonly SignInMethodData $signIn,
        public readonly AccountStatus $status,
        public readonly string|null $identity,
        public readonly string|null $workspace,
        public readonly bool $isActive,
        public readonly bool $isStartDefault,
        public readonly string|null $startModel,
        public readonly string|null $startEffort,
        public readonly int $runningCount,
        public readonly string|null $checkedAt,
        public readonly string|null $expiresAt,
        #[DataCollectionOf(AccountStartData::class)]
        public readonly array $recentStarts,
        public readonly AccountUsageData|Optional $usage,
    ) {}
}
