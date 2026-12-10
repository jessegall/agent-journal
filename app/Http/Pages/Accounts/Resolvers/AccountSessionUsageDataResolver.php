<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Http\Pages\Accounts\Data\AccountSessionUsageData;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Profiles\AccountPageRequest;
use App\Http\Resolvers\Accounts\AccountSessionUsageResolver;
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
