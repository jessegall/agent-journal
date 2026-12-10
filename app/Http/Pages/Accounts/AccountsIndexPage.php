<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Layouts\Accounts\AccountsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Accounts page with no account chosen: the list alone, its slot showing where to start.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountsIndexPage extends AccountsPageLayout {}
