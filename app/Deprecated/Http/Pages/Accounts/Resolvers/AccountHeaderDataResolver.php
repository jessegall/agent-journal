<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Resolvers;

use App\Deprecated\Accounts\AccountList;
use App\Deprecated\Http\Pages\Accounts\Data\AccountHeaderData;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Resolvers\Accounts\AccountPageTargetResolver;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The account the address names, as the header of its page; an account that is gone sends the browser back to the
 * list.
 *
 * @extends PageDataResolver<AccountHeaderData>
 */
#[Scoped]
final class AccountHeaderDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly AccountList $list,
        private readonly AccountPageTargetResolver $account,
    ) {}

    protected function resolveValue(): AccountHeaderData
    {
        $account = $this->account->resolve();

        return AccountHeaderData::from([
            'record' => $account->asResource(),
            'signIn' => $this->list->methodOf($account),
            'status' => $this->list->statusOf($account),
            'expiresAt' => null,
            'usage' => Optional::create(),
        ]);
    }
}
