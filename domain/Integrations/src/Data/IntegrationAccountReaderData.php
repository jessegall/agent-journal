<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationVersion;
use Illuminate\Container\Container;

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
            ->withImage($integrationAccount->image())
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
            ->withFieldWhenSet(__('integrations.account.key'), $integrationAccount->keyLine())
            ->withField(__('integrations.account.state'), $integrationAccount->readiness()->label())
            ->withSectionWhenSet(__('integrations.lists.title'), self::listLinesOf($integrationAccount));

        foreach (Option::fromValue($integrationAccount->describedService) as $service) {
            return self::withDescribed($reader, $service);
        }

        if (! $integrationAccount->server->isDefined() && $integrationAccount->approvedService()->isEmpty()) {
            $reader = $reader->withFact(__('integrations.account.unavailable'));
        }

        return $reader->withSectionWhenSet(__('integrations.account.imports'), $integrationAccount->importLines());
    }

    /**
     * The reader with who set the described service up, its address and the actions it offers.
     */
    private static function withDescribed(RecordReaderData $reader, DescribedService $service): RecordReaderData
    {
        $definition = $service->definition;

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
            ->withFact(self::creditOf($service));
    }

    /**
     * Who made the service: the agent that proposed its first version with who approved it, or its owner alone.
     */
    private static function creditOf(DescribedService $service): string
    {
        $names = Container::getInstance()->make(ActorNameReader::class);
        $first = $service->originalVersion();

        $approver = $first->map(static fn (IntegrationVersion $version): string => $version->approver_actor_id)
            ->getOrElse($service->account->owner_actor_id);

        return $first->flatMap(static fn (IntegrationVersion $version): Option => $version->proposer_actor_id)
            ->map(static fn (string $proposer): string => __('integrations.account.proposed', [
                'agent' => $names->nameOf($proposer),
                'name' => $names->nameOf($approver),
            ]))
            ->getOrElse(__('integrations.account.set_up', ['name' => $names->nameOf($approver)]));
    }

    /**
     * What a connected ready service can list, such as its repositories.
     *
     * @param  IntegrationAccount  $account
     * @return list<ReaderLineData>
     */
    private static function listLinesOf(IntegrationAccount $account): array
    {
        if ($account->readiness()->isNot(IntegrationReadiness::Ready)) {
            return [];
        }

        return $account->listLines();
    }
}
