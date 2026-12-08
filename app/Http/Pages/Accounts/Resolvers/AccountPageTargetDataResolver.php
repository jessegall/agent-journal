<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\AccountList;
use App\Accounts\Models\Account;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Profiles\AccountPageRequest;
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

        $record = $this->list->recordsOf([$account])[0];

        $start = $this->list->startAccountOf($record->driver);

        return AccountPageTargetData::from([
            'account' => $record,
            'startAccountId' => $start?->id,
            'startAccountLabel' => $start?->label,
            'hasStartDefault' => $start !== null && $start->is_start_default,
        ]);
    }
}
