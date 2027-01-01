<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Http\Menus\Data\MenuItemData;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * What a menu shows behind one account, and whether its repositories are still being read.
 */
final class AccountListing extends JournalDto
{
    /**
     * @param  IntegrationAccount  $account
     * @param  list<MenuItemData>  $items
     * @param  bool  $isPending
     */
    public function __construct(
        public readonly IntegrationAccount $account,
        public readonly array $items,
        public readonly bool $isPending = false,
    ) {}
}
