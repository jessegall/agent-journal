<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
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
        $reader = self::titled($integrationAccount->provider->label())
            ->withIcon(Icon::Github)
            ->withMeta(__('integrations.account.from_integration_account.with_meta', ['number' => $integrationAccount->number]))
            ->withState($integrationAccount->status->label(), $integrationAccount->status->tone())
            ->withFieldWhenSet(__('integrations.account.from_integration_account.with_field_when_set.connected_as'), $integrationAccount->login)
            ->withFieldWhenSet(__('integrations.account.from_integration_account.with_field_when_set.run_this_line'), $integrationAccount->connect_command);

        $lines = $integrationAccount->importLines();

        if ($lines === []) {
            return $reader;
        }

        return $reader->withSection('Imports', $lines);
    }
}
