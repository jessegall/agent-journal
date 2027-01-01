<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventJobSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\JournalLinks\Events\GuestJoined;
use Domain\JournalLinks\Jobs\FillGuestLines;
use Domain\JournalLinks\Jobs\KeepGuestLine;
use Illuminate\Container\Attributes\Singleton;
use Override;

/**
 * Keeps the text guests read in step with the messages of a chat that has a guest link.
 */
#[Singleton]
final readonly class GuestLineListener implements EventJobSource
{
    public function __construct(private GuestChatCache $guests) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function jobFor(BusMessage $event): Option
    {
        if ($event instanceof GuestJoined) {
            $inboxId = $event->inboxId->filter(static fn (): bool => $event->readsEarlier);

            return $inboxId->map(static fn (string $id): FillGuestLines => new FillGuestLines($id));
        }

        $isOfWords = $event instanceof MessageCreated || $event instanceof MessageUpdated
            || $event instanceof MessageDeleted;

        if (! $isOfWords || ! $this->guests->hasGuestLink($event->inboxId)) {
            return new None();
        }

        return new Some(new KeepGuestLine($event->inboxId, $event->messageId));
    }
}
