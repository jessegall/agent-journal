<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\Models\Account;
use App\Http\Requests\Profiles\AccountPageRequest;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Redirector;

/**
 * The account the address names, read once for every prop of its page; an account that is gone sends the browser
 * back to the list.
 */
#[Scoped]
final class PageAccountReader
{
    private Account|null $account = null;

    public function __construct(
        private readonly AccountPageRequest $request,
        private readonly Redirector $redirects,
    ) {}

    public function account(): Account
    {
        $this->account ??= Account::query()->whereKey($this->request->targetId())->first();

        return $this->account ?? throw new HttpResponseException($this->redirects->route('accounts.accounts'));
    }
}
