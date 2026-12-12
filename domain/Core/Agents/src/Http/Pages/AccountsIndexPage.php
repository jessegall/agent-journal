<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use Domain\Core\Agents\Http\Layouts\AccountsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The accounts alone, before one is opened.
 */
#[TypeScript]
final class AccountsIndexPage extends AccountsPageLayout {}
