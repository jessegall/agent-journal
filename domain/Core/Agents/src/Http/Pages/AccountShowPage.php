<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AccountsPageLayout;
use Domain\Core\Agents\Http\Requests\AccountRequest;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every account, with the card of the one the address names in view.
 */
#[TypeScript]
#[Route('/accounts/{account}', 'accounts.show')]
final class AccountShowPage extends AccountsPageLayout
{
    #[Hidden, FromContainer(AccountRequest::class)]
    public AccountRequest $request;

    #[Ulid]
    #[Computed]
    public string $shownAccountId {
        get => $this->request->record()->id;
    }
}
