<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Data;

use App\Deprecated\Accounts\Data\AccountUsageData;
use App\Deprecated\Accounts\Data\SignInMethodData;
use App\Deprecated\Accounts\Enums\AccountStatus;
use App\Deprecated\Accounts\Resources\AccountResource;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Http\Pages\ListPage\Data\FormData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chosen account's header: its name, driver, how it signs in, its state, its start defaults and the form that
 * renames it. Never its sessions.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountHeaderData extends Data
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

    public FormData $rename;

    public function __construct(
        #[Hidden]
        public readonly AccountResource $record,
        public readonly SignInMethodData $signIn,
        public readonly AccountStatus $status,
        public readonly string|null $expiresAt,
        public readonly AccountUsageData|Optional $usage,
    ) {
        $this->rename = FormData::forAction('rename', 'Name', route('accounts.rename', $this->record->id, false));
    }
}
