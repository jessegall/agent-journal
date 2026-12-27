<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Integrations\Commands\NoteKeyEnd\NoteKeyEndCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Notifies each user whose key ends within a week, once for each end.
 */
#[RunEvery(30)]
final class NoteEndingKeys implements BusMessage, ShouldQueue
{
    /**
     * How long before its end a user is notified, in days.
     */
    private const int DAYS_BEFORE = 7;

    /**
     * Notes the end of each key that ends by then.
     */
    public function handle(CommandBus $commands): void
    {
        $day = now()->addDays(self::DAYS_BEFORE);

        foreach (IntegrationAccount::query()->withKeyEndingBy($day)->pluck('id') as $accountId) {
            $commands->dispatch(new NoteKeyEndCommand($accountId));
        }
    }
}
