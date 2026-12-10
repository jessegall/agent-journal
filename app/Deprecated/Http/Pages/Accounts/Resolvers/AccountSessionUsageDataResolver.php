<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Resolvers;

use App\Deprecated\Http\Pages\Accounts\Data\AccountSessionUsageData;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Profiles\AccountPageRequest;
use App\Deprecated\Http\Resolvers\Accounts\AccountSessionUsageResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * How many sessions run on the account the address names, and its recent starts.
 *
 * @extends PageDataResolver<AccountSessionUsageData>
 */
#[Scoped]
final class AccountSessionUsageDataResolver extends PageDataResolver
{
    public function __construct(private readonly AccountPageRequest $request) {}

    protected function resolveValue(): AccountSessionUsageData
    {
        $id = $this->request->targetId();
        $sessions = AccountSessionUsageResolver::of([$id])->resolve();

        return AccountSessionUsageData::from([
            'runningCount' => $sessions->runningCountOf($id),
            'recentStarts' => $sessions->recentOf($id),
        ]);
    }
}
