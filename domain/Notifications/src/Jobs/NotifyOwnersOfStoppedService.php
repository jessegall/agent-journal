<?php

declare(strict_types=1);

namespace Domain\Notifications\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Options\Some;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\StoppedService;
use App\Engine\Updates\Enums\StoppedServiceOutcome;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Notifies the owners of the journal once when a service that stopped on its own came back, or did not.
 */
#[RunEvery(1)]
final class NotifyOwnersOfStoppedService implements BusMessage, ShouldQueue
{
    /**
     * How long it is remembered that the owners were notified of one stop.
     */
    private const int REMEMBERED_SECONDS = 86_400;

    /**
     * Looks at what the updater reports of stopped services; nothing while there is none.
     */
    public function handle(
        UpdateFolder $folder,
        CommandBus $commands,
        JournalOwners $owners,
        CurrentActor $current,
        Repository $cache,
    ): void {
        if (! $folder->isReporting()) {
            return;
        }

        foreach ($folder->stoppedServices() as $service) {
            if ($service->outcome->is(StoppedServiceOutcome::Down)) {
                continue;
            }

            $occurrence = self::occurrenceOf($service, $cache);

            if ($cache->has($occurrence)) {
                continue;
            }

            $title = self::titleOf($service);
            $text = self::textOf($service);

            foreach ($owners->ids() as $ownerId) {
                $command = new CreateNotificationCommand(CreateNotificationData::new($title, $text, $ownerId, new Some($occurrence)));

                $current->actingAsJournal(static fn (): mixed => $commands->dispatch($command));
            }

            $cache->put($occurrence, true, self::REMEMBERED_SECONDS);
        }
    }

    /**
     * The name of what the owners are told of this stop. A stop given up on also counts as told that it came back, so
     * nothing of that follows.
     */
    private static function occurrenceOf(StoppedService $service, Repository $cache): string
    {
        $stop = "notifications.stopped-service.{$service->service}.{$service->since}";

        if ($service->outcome->is(StoppedServiceOutcome::Back)) {
            return $stop;
        }

        $cache->put($stop, true, self::REMEMBERED_SECONDS);

        return "{$stop}.gave-up";
    }

    /**
     * What the notification is headed.
     */
    private static function titleOf(StoppedService $service): string
    {
        if ($service->isDown()) {
            return __('notifications.service.down_title');
        }

        return __('notifications.service.back_title');
    }

    /**
     * The line that names the service and why it stopped.
     */
    private static function textOf(StoppedService $service): string
    {
        $values = [
            'service' => $service->service,
            'reason' => $service->reason(),
        ];

        if ($service->isDown()) {
            return __('notifications.service.down', $values);
        }

        return __('notifications.service.back', $values);
    }
}
