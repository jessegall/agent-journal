<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AccountsPageLayout;
use Domain\Core\Agents\Http\Requests\AccountIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every account.
 */
#[TypeScript]
#[Route('/accounts', 'accounts.index')]
#[PageRequest(AccountIndexRequest::class)]
final class AccountsIndexPage extends AccountsPageLayout {}
