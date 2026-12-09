<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\AccountList;
use App\Accounts\Models\Account;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Profiles\AccountPageRequest;
use App\Http\Resolvers\Accounts\AccountSessionUsageResolver;
use App\Http\Resolvers\Accounts\LabelledAccountsResolver;
use App\Http\View\Accounts\AccountPageTargetData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Redirector;

/**
 * The account an account's page is about, with the account new starts of its driver run on; an account that is
 * gone sends the browser back to the list.
 *
 * @extends PageDataResolver<AccountPageTargetData>
 */
#[Scoped]
final class AccountPageTargetDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly AccountList $list,
        private readonly AccountPageRequest $request,
        private readonly Redirector $redirects,
    ) {}

    protected function resolveValue(): AccountPageTargetData
    {
        $account = Account::query()->whereKey($this->request->targetId())->first();

        if ($account === null) {
            throw new HttpResponseException($this->redirects->route('accounts.accounts'));
        }

        $sessions = AccountSessionUsageResolver::of([$account->id])->resolve();
        $record = $this->list->recordsOf([$account], $sessions)[0];

        $accounts = LabelledAccountsResolver::now()->resolve();
        $resources = array_map(static fn (Account $listed) => $listed->asResource(), $accounts);
        $start = $this->list->startAccountAmong($resources, $record->driver)->getOrElse(null);

        return AccountPageTargetData::from([
            'account' => $record,
            'startAccountId' => $start?->id,
            'startAccountLabel' => $start?->label,
            'hasStartDefault' => $start !== null && $start->isStartDefault,
        ]);
    }
}
