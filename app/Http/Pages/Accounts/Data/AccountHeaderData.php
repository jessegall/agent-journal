<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Data;

use App\Accounts\Data\AccountUsageData;
use App\Accounts\Data\SignInMethodData;
use App\Accounts\Enums\AccountStatus;
use App\Drivers\DriverKey;
use App\Http\Pages\ListPage\Data\FormData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chosen account's header: its name, driver, how it signs in, its state, its start defaults and the form that
 * renames it. Never its sessions.
 */
#[TypeScript]
final class AccountHeaderData extends Data
{
    public FormData $rename;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly DriverKey $driver,
        public readonly string $label,
        public readonly int $nameRevision,
        public readonly bool $isStartDefault,
        public readonly string|null $startModel,
        public readonly string|null $startEffort,
        public readonly SignInMethodData $signIn,
        public readonly AccountStatus $status,
        public readonly string|null $expiresAt,
        public readonly AccountUsageData|Optional $usage,
    ) {
        $this->rename = FormData::forAction('rename', 'Name', route('accounts.rename', $this->id, false));
    }
}
