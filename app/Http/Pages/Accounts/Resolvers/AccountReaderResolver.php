<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\AccountList;
use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\AccountsRequest;
use App\Http\View\Accounts\AccountReader;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Redirector;
use Spatie\LaravelData\Optional;

/**
 * The chosen account read beside the list, with the account new starts of its driver run on; none while an account is added or none is chosen, and an account that is gone sends the browser back to the list.
 *
 * @extends Resolver<AccountReader|Optional>
 */
final class AccountReaderResolver extends Resolver
{
    public function __construct(
        private readonly AccountList $list,
        private readonly AccountsRequest $request,
        private readonly Redirector $redirects,
    ) {}

    public function resolve(): AccountReader|Optional
    {
        $chosen = $this->request->account();

        if ($chosen === null || $this->request->isAdding()) {
            return Optional::create();
        }

        $row = $this->list->reader($chosen);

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
