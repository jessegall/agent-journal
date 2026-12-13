<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * An integration account as an item of its list, built from the model.
 */
final class IntegrationAccountListItemData extends ListPageItemData
{
    /**
     * The account as an item of the integrations list.
     */
    public static function fromIntegrationAccount(IntegrationAccount $integrationAccount): ListPageItemData
    {
        $href = route('integrations.show', $integrationAccount->id);
        $label = $integrationAccount->provider->label();
        $item = self::of($integrationAccount->id, $label, Icon::Github, $href);

        return $item->withLine($integrationAccount->login->getOrElse(__('integrations.account_list_item.from_integration_account.get_or_else')));
    }
}
