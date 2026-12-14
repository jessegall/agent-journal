<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AccountsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The accounts alone, before one is opened.
 */
#[TypeScript]
#[Route('/accounts', 'accounts.index')]
final class AccountsIndexPage extends AccountsPageLayout {}
