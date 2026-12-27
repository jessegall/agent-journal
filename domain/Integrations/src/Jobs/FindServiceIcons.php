<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Integrations\Commands\KeepServiceIcon\KeepServiceIconCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ServiceIconFinder;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Finds the icon of each service that has none yet, and looks once a month whether it changed.
 */
#[RunEvery(1)]
final class FindServiceIcons implements BusMessage, ShouldQueue
{
    /**
     * The most services looked up in one round; the rest follows the next round.
     */
    private const int ROUND_LIMIT = 3;

    /**
     * Looks at the site of each service and keeps what it shows.
     */
    public function handle(ServiceIconFinder $icons, CommandBus $commands): void
    {
        $accounts = IntegrationAccount::query()->awaitingIcon()->with('describedService')->oldest('id')
            ->limit(self::ROUND_LIMIT)
            ->get();

        foreach ($accounts as $account) {
            $found = $account->actionHost()->flatMap($icons->find(...));

            $commands->dispatch(new KeepServiceIconCommand($account->id, $found));
        }
    }
}
