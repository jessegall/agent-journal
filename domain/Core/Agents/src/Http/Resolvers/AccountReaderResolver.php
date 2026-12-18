<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\Data\AccountReaderData;
use Domain\Core\Agents\Http\Requests\AccountRequest;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * The account the address names, with the agents on it and the account they go on with once it is removed.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class AccountReaderResolver implements PageResolver
{
    public function __construct(private AccountRequest $request) {}

    /**
     * The account as the reader beside the list shows it.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $account = $this->request->record();
        $agents = Agent::query()->onAccount($account->id)->newestNumberFirst()->get();
        $accounts = Account::query()->heldFor($account->provider)->newestFirst()->get();
        $next = $accounts->reject($account->is(...))->first();

        return AccountReaderData::ofAccount($account, $agents, Option::fromValue($next));
    }
}
