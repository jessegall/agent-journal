<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\KeepGuestLine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Dto\NewGuestLine;
use Domain\JournalLinks\Models\GuestLine;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Support\GuestLineReader;

#[Handles(KeepGuestLineCommand::class)]
final readonly class KeepGuestLineHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes, private GuestLineReader $lines) {}

    /**
     * Writes or removes the line of the message, and notifies the guest program when what it shows changed.
     */
    public function handle(KeepGuestLineCommand $command): bool
    {
        $line = $this->inboxes->findMessageById($command->messageId)->flatMap($this->lines->lineOf(...));

        $isChanged = $line->map(self::keep(...))
            ->getOrCall(static fn (): bool => GuestLine::drop($command->messageId));

        if ($isChanged) {
            GuestLink::ring($command->inboxId);
        }

        return $isChanged;
    }

    /**
     * Writes the line, and notes whether an answer is still to come when it is new.
     */
    private static function keep(NewGuestLine $line): bool
    {
        $written = GuestLine::create($line);

        if ($written->wasRecentlyCreated) {
            GuestLink::noteWork($line);
        }

        return $written->isWritten();
    }
}
