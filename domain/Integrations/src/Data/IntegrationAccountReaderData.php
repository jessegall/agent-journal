<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Enums\Icon;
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
        $reader = self::titled($integrationAccount->service_name)
            ->withIcon(Icon::Github)
            ->withMeta(__('integrations.account.from_integration_account.with_meta', ['number' => $integrationAccount->number]))
            ->withFieldWhenSet(__('integrations.account.from_integration_account.with_field_when_set.connected_as'), $integrationAccount->login)
            ->withFieldWhenSet(__('integrations.account.from_integration_account.with_field_when_set.run_this_line'), $integrationAccount->connect_command);

        $readiness = $integrationAccount->readiness();

        if ($readiness->isOneOf(IntegrationReadiness::ApprovalNeeded, IntegrationReadiness::Ready)) {
            $reader = $reader->withField(__('integrations.account.reads'), $readiness->readsLine());
        }

        if ($readiness->is(IntegrationReadiness::Ready)) {
            $reader = $reader->withSection(__('integrations.lists.title'), $integrationAccount->listLines());
        }

        $isWithdrawn = $integrationAccount->approvedService()->isEmpty();

        if ($isWithdrawn) {
            $reader = $reader->withFact(__('integrations.account.unavailable'));
        }

        $lines = $integrationAccount->importLines();

        if ($lines === []) {
            return $reader;
        }

        return $reader->withSection('Imports', $lines);
    }
}
