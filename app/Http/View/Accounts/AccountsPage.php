<?php

declare(strict_types=1);

namespace App\Http\View\Accounts;

use App\Accounts\AccountList;
use App\Accounts\Data\AccountListPageData;
use App\Http\Requests\Profiles\AccountsRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Redirector;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Accounts page: a page of the owner's accounts, with the sign-in form while one is being added, and the account
 * chosen read beside them.
 */
#[TypeScript]
final class AccountsPage extends Data
{
    private const int PAGE_SIZE = 25;

    public readonly string|null $chosen;

    public readonly string|null $back;

    public readonly Lazy|AccountListPageData $accounts;

    public readonly Lazy|AccountReader|Optional $reader;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(AccountList::class)]
        public readonly AccountList $list,
        #[Hidden, FromContainer(AccountsRequest::class)]
        public readonly AccountsRequest $request,
        #[Hidden, FromContainer(Redirector::class)]
        public readonly Redirector $redirects,
    ) {
        $this->chosen = $this->request->account();
        $this->back = $this->request->back();
        $this->accounts = Lazy::closure(fn () => $this->resolveAccounts());
        $chosen = $this->chosen;

        $this->reader = $chosen !== null && ! $this->request->isAdding()
            ? Lazy::closure(fn () => $this->resolveReader($chosen))
            : Optional::create();
    }

    // ----------[ Resolvers ]----------

    /**
     * A page past the last sends the browser to the last one there is.
     */
    private function resolveAccounts(): AccountListPageData
    {
        $asked = $this->request->page();
        $page = $this->list->page($asked, self::PAGE_SIZE, $this->request->isAdding());

        if ($page->page !== $asked) {
            throw new HttpResponseException(
                $this->redirects->to($this->request->fullUrlWithQuery(['page' => $page->page])),
            );
        }

        return $page;
    }

    /**
     * An account that is gone sends the browser back to the list.
     */
    private function resolveReader(string $accountId): AccountReader
    {
        $row = $this->list->reader($accountId);

        if ($row === null) {
            throw new HttpResponseException($this->redirects->route('accounts.accounts'));
        }

        $start = $this->list->startAccountOf($row->driver);

        return AccountReader::from([
            'account' => $row,
            'startAccountId' => $start?->id,
            'startAccountLabel' => $start?->label,
            'hasStartDefault' => $start !== null && $start->is_start_default,
        ]);
    }
}
