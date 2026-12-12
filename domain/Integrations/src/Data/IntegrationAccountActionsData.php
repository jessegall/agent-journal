<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * A integration account's actions, in its list item's menu, built from the model.
 */
final class IntegrationAccountActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this integration account?';

    private const string DELETED = 'Integration account deleted.';

    /**
     * Deleting the integration account, once it is confirmed.
     */
    public static function fromIntegrationAccount(IntegrationAccount $integrationAccount): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteIntegrationAccountCommand::class,
            $integrationAccount->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
