<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Accounts;

use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Http\Requests\Profiles\AccountPageRequest;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Redirector;

/**
 * The account the address names, read once for every prop of its page; an account that is gone sends the browser
 * back to the list.
 *
 * @extends AbstractResolver<Account>
 */
#[Scoped]
final class AccountPageTargetResolver extends AbstractResolver
{
    public function __construct(
        private readonly AccountPageRequest $request,
        private readonly Redirector $redirects,
    ) {}

    protected function resolveValue(): Account
    {
        $account = Account::query()->whereKey($this->request->targetId())->first();

        return $account ?? throw new HttpResponseException($this->redirects->route('accounts.accounts'));
    }
}
