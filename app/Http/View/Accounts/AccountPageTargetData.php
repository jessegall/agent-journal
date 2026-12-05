<?php

declare(strict_types=1);

namespace App\Http\View\Accounts;

use App\Accounts\Data\AccountSummaryData;
use App\Http\Pages\ListPage\Data\FormData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The account read beside the list, and the account new starts of its driver run on: the default, or with none
 * chosen the first signed-in one.
 */
#[TypeScript]
final class AccountPageTargetData extends Data
{
    public FormData $rename;

    public function __construct(
        public readonly AccountSummaryData $account,
        #[Ulid]
        public readonly string|null $startAccountId,
        public readonly string|null $startAccountLabel,
        public readonly bool $hasStartDefault,
    ) {
        $this->rename = FormData::forAction('rename', 'Name', route('accounts.rename', $this->account->id, false));
    }
}
