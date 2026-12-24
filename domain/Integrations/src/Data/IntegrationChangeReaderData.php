<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Integrations\Models\IntegrationChange;
use Illuminate\Container\Container;

/**
 * A prepared change as the page shows it: which agent prepared it, where it goes, and how far it is. Its page adds
 * what is sent.
 */
final class IntegrationChangeReaderData extends RecordReaderData
{
    /**
     * The change with its service and its agent.
     */
    public static function fromIntegrationChange(IntegrationChange $integrationChange): RecordReaderData
    {
        $account = $integrationChange->getAccount();
        $status = $integrationChange->currentStatus();
        $names = Container::getInstance()->make(ActorNameReader::class);

        return self::titled($integrationChange->title)
            ->withIcon(Icon::Connections, $status->iconStatus())
            ->withField(__('integrations.account.state'), $status->label())
            ->withField(__('integrations.change.asked_by'), $names->nameOf($integrationChange->actor_id))
            ->withField(__('integrations.change.service'), $account->service_name)
            ->withField(__('integrations.account.address'), $account->getDescribedService()->definition->destination);
    }
}
