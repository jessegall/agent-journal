<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * An integration account as the reader beside its list shows it, built from the model.
 */
final class IntegrationAccountReaderData extends RecordReaderData
{
    /**
     * The most actions a page names.
     */
    private const int ACTION_LIMIT = 50;

    /**
     * The account with its login, the line that connects it while it waits, and its imports.
     */
    public static function fromIntegrationAccount(IntegrationAccount $integrationAccount): RecordReaderData
    {
        $reader = self::titled($integrationAccount->displayName())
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
            ->withField(__('integrations.account.state'), $integrationAccount->readiness()->label())
            ->withSectionWhenSet(__('integrations.lists.title'), self::listLinesOf($integrationAccount));

        foreach ($integrationAccount->definition as $definition) {
            return self::withDescribed($reader, $definition);
        }

        if ($integrationAccount->approvedService()->isEmpty()) {
            $reader = $reader->withFact(__('integrations.account.unavailable'));
        }

        return $reader->withSectionWhenSet(__('integrations.account.imports'), $integrationAccount->importLines());
    }

    /**
     * The reader with the address of the described service and the actions it offers.
     */
    private static function withDescribed(
        RecordReaderData $reader,
        IntegrationDefinitionData $definition,
    ): RecordReaderData {
        $lines = array_map(
            static fn (IntegrationActionData $action): ReaderLineData => ReaderLineData::from([
                'text' => $action->label,
                'note' => $action->key,
            ]),
            array_slice($definition->actions, 0, self::ACTION_LIMIT),
        );

        $title = trans_choice('integrations.account.actions', count($definition->actions));

        return $reader->withField(__('integrations.account.address'), $definition->destination)
            ->withSectionWhenSet($title, $lines)
            ->withFact(__('integrations.account.profiles_hint'));
    }

    /**
     * What a connected ready service can list, such as its repositories.
     *
     * @param  IntegrationAccount  $account
     * @return list<ReaderLineData>
     */
    private static function listLinesOf(IntegrationAccount $account): array
    {
        if ($account->definition->isDefined() || $account->readiness()->isNot(IntegrationReadiness::Ready)) {
            return [];
        }

        return $account->listLines();
    }
}
