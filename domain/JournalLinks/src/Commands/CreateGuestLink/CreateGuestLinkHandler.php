<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\CreateGuestLink;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Data\GuestInvitationData;
use Domain\JournalLinks\Data\GuestLinkReceiptData;
use Domain\JournalLinks\Dto\GuestRequested;
use Domain\JournalLinks\Dto\StandingAddress;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Support\GuestHosts;
use Domain\JournalLinks\Support\GuestPlaces;
use Domain\JournalLinks\Support\StandingAddressReader;

#[Handles(CreateGuestLinkCommand::class)]
final readonly class CreateGuestLinkHandler extends CommandHandler
{
    public function __construct(
        private GuestHosts $hosts,
        private GuestPlaces $places,
        private StandingAddressReader $addresses,
    ) {}

    /**
     * Makes the link once, and gives the same receipt when the same person asks the same again after a lost answer.
     */
    public function handle(CreateGuestLinkCommand $command, Actor $actor): GuestLinkReceiptData
    {
        $actorId = $this->hosts->inviterFor($actor->actorId(), $command->inboxId);

        $requested = $command->requested;

        foreach (GuestLink::query()->forInbox($command->inboxId)->notEnded()->madeBy($requested->operationId)
            ->option() as $made) {
            return $made->receiptFor($actorId, $requested);
        }

        $address = $this->addresses->required();

        $this->places->free($command->inboxId, $requested->replacesLinkId);

        return $this->made($command->inboxId, $actorId, $requested, $address)->receiptFor($actorId, $requested);
    }

    /**
     * The new link, in a free place of the chat and of the journal.
     */
    private function made(
        string $inboxId,
        string $actorId,
        GuestRequested $requested,
        StandingAddress $address,
    ): GuestLink {
        return GuestLink::create(GuestInvitationData::from([
            'inboxId' => $inboxId,
            'inviterActorId' => $actorId,
            'handle' => rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='),
            'inviteDigest' => $requested->inviteDigest,
            'operationId' => $requested->operationId,
            'minutes' => $requested->minutes,
            'withEarlier' => $requested->withEarlier,
            'host' => $address->host,
            'door' => $address->isTunnel ? 'tunnel' : 'direct',
            'chatSlot' => $this->places->inChat($inboxId),
            'journalSlot' => $this->places->inJournal(),
        ]));
    }
}
