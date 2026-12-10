<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use App\Deprecated\Accounts\Enums\AccountStatus;
use App\Deprecated\Accounts\Resources\AccountResource;
use App\Deprecated\Drivers\DriverKey;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Accounts\Data\SignInMethodData;
use App\Deprecated\Accounts\Data\AccountStartData;
use App\Deprecated\Accounts\Data\AccountUsageData;

/**
 * One saved account as its owner sees it: its name, driver, how it signs in, its state, the identity and workspace its
 * driver reported, whether new starts use it and with which model and effort, how many starts run on it, when it was
 * last checked and the usage its drivers reported. Never its folder or a credential.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountSummaryData extends Data
{
    #[Ulid]
    #[Computed]
    public string $id {
        get => $this->record->id;
    }

    #[Computed]
    public DriverKey $driver {
        get => $this->record->driver;
    }

    #[Computed]
    public string $label {
        get => $this->record->label;
    }

    #[Computed]
    public int $nameRevision {
        get => $this->record->nameRevision;
    }

    #[Computed]
    public bool $isStartDefault {
        get => $this->record->isStartDefault;
    }

    #[Computed]
    public string|null $startModel {
        get => $this->record->startModel;
    }

    #[Computed]
    public string|null $startEffort {
        get => $this->record->startEffort;
    }

    /**
     * @param  list<AccountStartData>  $recentStarts
     */
    public function __construct(
        #[Hidden]
        public readonly AccountResource $record,
        public readonly SignInMethodData $signIn,
        public readonly AccountStatus $status,
        public readonly string|null $identity,
        public readonly string|null $workspace,
        public readonly bool $isActive,
        public readonly int $runningCount,
        public readonly string|null $checkedAt,
        public readonly string|null $expiresAt,
        #[DataCollectionOf(AccountStartData::class)]
        public readonly array $recentStarts,
        public readonly AccountUsageData|Optional $usage,
    ) {}
}
