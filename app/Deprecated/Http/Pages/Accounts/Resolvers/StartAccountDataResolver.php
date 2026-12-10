<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Resolvers;

use App\Deprecated\Accounts\AccountList;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Http\Pages\Accounts\Data\StartAccountData;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Resolvers\Accounts\AccountPageTargetResolver;
use App\Deprecated\Http\Resolvers\Accounts\LabelledAccountsResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The account new starts of the chosen account's driver run on, with whether it is the default; it reads no sessions.
 *
 * @extends PageDataResolver<StartAccountData>
 */
#[Scoped]
final class StartAccountDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly AccountList $list,
        private readonly AccountPageTargetResolver $account,
    ) {}

    protected function resolveValue(): StartAccountData
    {
        $accounts = LabelledAccountsResolver::now()->resolve();
        $resources = array_map(static fn (Account $listed) => $listed->asResource(), $accounts);
        $start = $this->list->startAccountAmong($resources, $this->account->resolve()->driver)->getOrElse(null);

        return StartAccountData::from([
            'startAccountId' => $start?->id,
            'startAccountLabel' => $start?->label,
            'hasStartDefault' => $start !== null && $start->isStartDefault,
        ]);
    }
}
