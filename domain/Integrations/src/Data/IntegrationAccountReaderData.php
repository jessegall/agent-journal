<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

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
            ->withMeta("Integration {$integrationAccount->number}")
            ->withState($integrationAccount->status->label(), $integrationAccount->status->tone())
            ->withFieldWhenSet('Connected as', $integrationAccount->login)
            ->withFieldWhenSet('Run this line to connect', $integrationAccount->connect_command);

        $reader = $integrationAccount->status->withActionsOn($reader, $integrationAccount->asResource());
        $lines = $integrationAccount->importLines();

        if ($lines === []) {
            return $reader;
        }

        return $reader->withSection('Imports', $lines);
    }
}
