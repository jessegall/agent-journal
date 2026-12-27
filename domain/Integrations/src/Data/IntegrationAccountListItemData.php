<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\IconStatus;
use Domain\Integrations\Enums\UpdateUse;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * An integration account as an item of its list, built from the model.
 */
final class IntegrationAccountListItemData extends ListPageItemData
{
    /**
     * The account as an item of the integrations list, which shows that its user has something to choose.
     */
    public static function fromIntegrationAccount(IntegrationAccount $integrationAccount): ListPageItemData
    {
        $href = route('integrations.show', $integrationAccount->id);
        $item = self::of($integrationAccount->id, $integrationAccount->title(), $integrationAccount->icon(), $href)
            ->withImage($integrationAccount->image());

        $readiness = $integrationAccount->readiness();

        $line = __('integrations.account_list_item.line', [
            'recipient' => $integrationAccount->recipient_name,
            'state' => $readiness->label(),
        ]);

        if ($integrationAccount->update_use->is(UpdateUse::Requested)) {
            return $item->withLine($line)
                ->withIconStatus(IconStatus::Waiting, __('core.frontend.words.needs_you'));
        }

        return $item->withLine($line)->withIconStatus($readiness->iconStatus(), $readiness->label());
    }
}
