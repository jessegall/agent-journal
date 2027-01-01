<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Integrations\Commands\KeepProviderIcon\KeepProviderIconCommand;
use Domain\Integrations\Commands\KeepServiceIcon\KeepServiceIconCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ServiceIcon;
use Domain\Integrations\Support\ProviderSiteReader;
use Domain\Integrations\Support\ServiceIconFinder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Finds the icon of each provider and service that has none yet, and looks once a month whether it changed.
 */
#[RunEvery(1)]
#[Queue('long'), Connection('long')]
final class FindServiceIcons implements BusMessage, ShouldQueue
{
    /**
     * The most providers, and the most services, looked up in one round; the rest follows the next round.
     */
    private const int ROUND_LIMIT = 3;

    /**
     * Looks at the site of each provider and service and keeps what it shows.
     */
    public function handle(ServiceIconFinder $icons, ProviderSiteReader $providers, CommandBus $commands): void
    {
        $hosts = array_values($providers->read());
        $settled = ServiceIcon::query()->settledFor($hosts)->limit(count($hosts))->pluck('host')->all();

        foreach (array_slice(array_values(array_diff($hosts, $settled)), 0, self::ROUND_LIMIT) as $host) {
            $commands->dispatch(new KeepProviderIconCommand($host, $icons->find($host)));
        }

        $accounts = IntegrationAccount::query()->awaitingIcon()->with('describedService')->oldest('id')
            ->limit(self::ROUND_LIMIT)
            ->get();

        foreach ($accounts as $account) {
            $found = $account->actionHost()->flatMap($icons->find(...));

            $commands->dispatch(new KeepServiceIconCommand($account->id, $found));
        }
    }
}
