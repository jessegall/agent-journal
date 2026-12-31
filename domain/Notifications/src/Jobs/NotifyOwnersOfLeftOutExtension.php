<?php

declare(strict_types=1);

namespace Domain\Notifications\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Extensions\Fit\Dto\LeftOutPackage;
use App\Engine\Extensions\LeftOutExtensionReader;
use App\Engine\Options\Some;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Notifies the owners of the journal once of each version of an extension that does not fit this journal.
 */
#[RunEvery(1)]
final class NotifyOwnersOfLeftOutExtension implements BusMessage, ShouldQueue
{
    /**
     * Looks at the extensions left out; nothing while there is none.
     */
    public function handle(
        LeftOutExtensionReader $extensions,
        CommandBus $commands,
        JournalOwners $owners,
        CurrentActor $current,
        Repository $cache,
    ): void {
        foreach ($extensions->read() as $extension) {
            $occurrence = "notifications.left-out-extension.{$extension->package}.{$extension->version}";

            if ($cache->has($occurrence)) {
                continue;
            }

            $title = __('notifications.extension.left_out_title');
            $text = self::textOf($extension);

            foreach ($owners->ids() as $ownerId) {
                $command = new CreateNotificationCommand(CreateNotificationData::new($title, $text, $ownerId, new Some($occurrence)));

                $current->actingAsJournal(static fn (): mixed => $commands->dispatch($command));
            }

            $cache->forever($occurrence, true);
        }
    }

    /**
     * The line that names the extension and what it misses.
     */
    private static function textOf(LeftOutPackage $extension): string
    {
        return __('notifications.extension.left_out', [
            'package' => $extension->package,
            'missing' => $extension->missing,
        ]);
    }
}
