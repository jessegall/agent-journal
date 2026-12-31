<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\JournalLinks\Commands\NoteOwnersNotified\NoteOwnersNotifiedCommand;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Notifications\NotificationsDomain;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Notifies the owners of the journal once that its tunnel is closed: when the service refused the sign-in, and when
 * shared chats have gone without it for a while.
 */
#[RunEvery(1)]
#[RequiresOptionalDomain(NotificationsDomain::class)]
final class NotifyOwnersOfClosedTunnel implements BusMessage, ShouldQueue
{
    /**
     * How many minutes shared chats go without the tunnel before the owners are notified.
     */
    private const int MINUTES = 10;

    /**
     * Looks at the tunnel that is to be open; nothing while there is none, or its owners were notified already.
     */
    public function handle(
        CommandBus $commands,
        NotificationsApi $notifications,
        JournalOwners $owners,
        CurrentActor $current,
        TunnelFinder $services,
    ): void {
        $closed = JournalTunnel::query()
            ->turnedOn()
            ->option()
            ->filter(static fn (JournalTunnel $tunnel): bool => $tunnel->owners_told_at->isEmpty())
            ->filter(self::isWorthNotifying(...));

        foreach ($closed as $tunnel) {
            $service = $services->find($tunnel->provider)
                ->map(static fn (Tunnel $service): string => $service->name())
                ->getOrElse($tunnel->provider);

            $title = __('journal-links.tunnels.told.title');
            $reason = $tunnel->reasonClosed($service);
            $occurrence = $tunnel->closedOccurrence();

            foreach ($owners->ids() as $ownerId) {
                $current->actingAsJournal(static fn () => $notifications->create($title, $reason, $ownerId, $occurrence));
            }

            $commands->dispatch(new NoteOwnersNotifiedCommand($tunnel->id));
        }
    }

    /**
     * Whether the tunnel waits for a sign-in, or left shared chats without an address for too long.
     */
    private static function isWorthNotifying(JournalTunnel $tunnel): bool
    {
        if ($tunnel->needsUser()) {
            return true;
        }

        return $tunnel->isClosedSince(now()->subMinutes(self::MINUTES))
            && JournalLink::query()->openAs(JournalLinkRole::Host)->exists();
    }
}
