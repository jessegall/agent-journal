<?php

declare(strict_types=1);

namespace Domain\Notifications\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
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
            if ($service->outcome->is(StoppedServiceOutcome::Down) || ! self::isNews($service, $cache)) {
                continue;
            }

            $title = self::titleOf($service);
            $text = self::textOf($service);

            foreach ($owners->ids() as $ownerId) {
                $command = new CreateNotificationCommand(CreateNotificationData::new($title, $text, $ownerId));

                $current->actingAsJournal(static fn (): mixed => $commands->dispatch($command));
            }
        }
    }

    /**
     * Whether this stop was not told of yet. That it did not come back is told also after it came back for a moment,
     * and nothing is told after that.
     */
    private static function isNews(StoppedService $service, Repository $cache): bool
    {
        $key = "notifications.stopped-service.{$service->service}.{$service->since}";

        if ($service->outcome->is(StoppedServiceOutcome::Back)) {
            return $cache->add($key, true, self::REMEMBERED_SECONDS);
        }

        $cache->put($key, true, self::REMEMBERED_SECONDS);

        return $cache->add("{$key}.gave-up", true, self::REMEMBERED_SECONDS);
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
