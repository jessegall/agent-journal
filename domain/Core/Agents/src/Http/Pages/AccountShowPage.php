<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Http\Requests\AccountRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Http\Layouts\AccountsPageLayout;
use Domain\Core\Agents\Http\Requests\AccountShowRequest;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every account, with the card of the one the address names in view.
 */
#[TypeScript]
#[Route('/accounts/{account}', 'accounts.show')]
#[PageRequest(AccountShowRequest::class)]
final class AccountShowPage extends AccountsPageLayout
{
    #[Hidden, FromContainer(AccountRequest::class)]
    public AccountRequest $request;

    #[Ulid]
    #[Computed]
    public ClosureLazy|string $shownAccountId {
        get => Lazy::closure(fn (): string => $this->request->record()->id);
    }
}
