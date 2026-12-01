<?php

declare(strict_types=1);

namespace App\Http\View\Accounts;

use App\Accounts\Data\AccountRowData;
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
    ) {}
}
