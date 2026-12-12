<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Http\Data\RecordActionsData;
use Domain\Integrations\Http\IntegrationFormFactory;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * An integration account's actions in its list item's menu and on its reader, built from the model.
 */
final class IntegrationAccountActionsData extends RecordActionsData
{
    /**
     * Cloning a repository once the account is connected, then disconnecting it.
     */
    public static function fromIntegrationAccount(IntegrationAccount $integrationAccount): self
    {
        $resource = $integrationAccount->asResource();
        $actions = self::of([IntegrationFormFactory::disconnect($resource)]);

        if ($integrationAccount->status->canClone()) {
            $form = IntegrationFormFactory::cloneForm($resource);

            return $actions->withPrimaryForm(IntegrationFormFactory::CLONE, $form);
        }

        return $actions;
    }
}
