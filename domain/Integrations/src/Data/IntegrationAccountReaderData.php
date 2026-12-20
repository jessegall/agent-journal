<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Http\Data\RecordReaderData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * An integration account as the reader beside its list shows it, built from the model.
 */
final class IntegrationAccountReaderData extends RecordReaderData
{
    /**
     * The account with its login, the line that connects it while it waits, and its imports.
     */
    public static function fromIntegrationAccount(IntegrationAccount $integrationAccount): RecordReaderData
    {
        $readiness = $integrationAccount->readiness();
        $lists = $readiness->is(IntegrationReadiness::Ready) ? $integrationAccount->listLines() : [];

        $reader = self::titled($integrationAccount->service_name)
            ->withIcon($integrationAccount->icon())
            ->withMeta(__('integrations.account.from_integration_account.with_meta', [
                'number' => $integrationAccount->number,
            ]))
            ->withFieldWhenSet(
                __('integrations.account.from_integration_account.with_field_when_set.connected_as'),
                $integrationAccount->login,
            )
            ->withFieldWhenSet(
                __('integrations.account.from_integration_account.with_field_when_set.run_this_line'),
                $integrationAccount->connect_command,
            )
            ->withField(__('integrations.account.state'), $readiness->label())
            ->withSectionWhenSet(__('integrations.lists.title'), $lists);

        if ($integrationAccount->approvedService()->isEmpty()) {
            $reader = $reader->withFact(__('integrations.account.unavailable'));
        }

        return $reader->withSectionWhenSet(__('integrations.account.imports'), $integrationAccount->importLines());
    }
}
