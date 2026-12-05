<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Resolvers;

use App\Accounts\AccountList;
use App\Http\Pages\Accounts\AccountListItem;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\Resolver;

/**
 * The accounts the add-account wizard shows, as plain list items, for the setup's account step, which links to none
 * of them.
 *
 * @extends Resolver<list<ListPageItemData>>
 */
final class AccountItemsResolver extends Resolver
{
    public function __construct(private readonly AccountList $accounts) {}

    /**
     * @return list<ListPageItemData>
     */
    public function resolve(): array
    {
        return array_map(AccountListItem::of(...), $this->accounts->addForm()->records);
    }
}
