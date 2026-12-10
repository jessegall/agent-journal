<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\AccountList;
use App\Http\Pages\Accounts\Data\AccountHeaderData;
use App\Http\Pages\PageDataResolver;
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
        private readonly PageAccountReader $reader,
    ) {}

    protected function resolveValue(): AccountHeaderData
    {
        $account = $this->reader->account();
        $resource = $account->asResource();

        return AccountHeaderData::from([
            'id' => $resource->id,
            'driver' => $resource->driver,
            'label' => $resource->label,
            'nameRevision' => $resource->nameRevision,
            'isStartDefault' => $resource->isStartDefault,
            'startModel' => $resource->startModel,
            'startEffort' => $resource->startEffort,
            'signIn' => $this->list->methodOf($account),
            'status' => $this->list->statusOf($account),
            'expiresAt' => null,
            'usage' => Optional::create(),
        ]);
    }
}
