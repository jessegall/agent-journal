<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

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
        $item = self::of($integrationAccount->id, $integrationAccount->title(), $integrationAccount->icon(), $href);

        $readiness = $integrationAccount->readiness();

        $line = __('integrations.account_list_item.line', [
            'recipient' => $integrationAccount->recipient_name,
            'state' => $readiness->label(),
        ]);

        return $item->withLine($line)->withIconStatus($readiness->iconStatus(), $readiness->label());
    }
}
