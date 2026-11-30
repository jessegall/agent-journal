<?php

declare(strict_types=1);

namespace App\Http\View\Accounts;

use App\Accounts\Data\AccountRowData;
use App\Accounts\Data\SelectedAccount;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The account read beside the list, with the page of its usage readings shown and how many there are.
 */
#[TypeScript]
final class AccountReader extends Data
{
    public function __construct(
        public readonly AccountRowData $account,
        public readonly int $usagePage,
        public readonly int $usageLastPage,
    ) {}

    public static function fromSelected(SelectedAccount $selected): self
    {
        return new self($selected->row, $selected->usagePage, $selected->usageLastPage);
    }
}
