<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Contracts\OutsiderReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Contracts\MessagePreparation;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Writes what the agent of a terminal chat wrote in its turn so far as its message, before someone else's message comes
 * in, so each stands in the chat where it was written. A text too long for one message waits for the end of the turn,
 * and none is written where someone of another journal reads along.
 */
final readonly class UnsentTextWriter implements MessagePreparation
{
    /**
     * How many of the newest messages of the inbox are looked through for the newest one of the agent.
     */
    private const int SEARCHED_MESSAGES_LIMIT = 10;

    public function __construct(
        private CurrentActor $current,
        private RunTextLog $texts,
        private InboxesApi $inboxes,
        private OutsiderReader $outsiders,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepare(string $inboxId): void
    {
        $origins = TerminalChat::query()->with('driverRun')->inInbox($inboxId)->option()
            ->flatMap(static fn (TerminalChat $chat): Option => Option::fromValue($chat->driverRun))
            ->map(static fn (DriverRun $run): RunOrigin => $run->origin())
            ->filterNot(fn (RunOrigin $origin): bool => $origin->actorId === $this->current->actor()->actorId())
            ->filterNot(fn (): bool => $this->outsiders->isIn($inboxId));

        foreach ($origins as $origin) {
            $this->writeTextsOf($origin, $inboxId);
        }
    }

    /**
     * Writes each text of the run that stands in no message yet as a message of its agent.
     */
    private function writeTextsOf(RunOrigin $origin, string $inboxId): void
    {
        $this->texts->writeUnwritten(
            $origin,
            fn (string $text, Option $writtenAt, string $key): bool => $this->writeMessage(
                $origin,
                $inboxId,
                $text,
                $key,
                $writtenAt,
            ),
        );
    }

    /**
     * Writes the text as a message of the agent, and says whether it stands in one now: it does not when it is too
     * long. A text that reached the journal after a later message still stands where the agent wrote it.
     *
     * @param  RunOrigin  $origin
     * @param  string  $inboxId
     * @param  string  $body
     * @param  string  $key
     * @param  Option<CarbonImmutable>  $writtenAt
     * @return bool
     */
    private function writeMessage(
        RunOrigin $origin,
        string $inboxId,
        string $body,
        string $key,
        Option $writtenAt = new None(),
    ): bool {
        if (mb_strlen($body) > CreateMessageData::BODY_LENGTH_LIMIT) {
            return false;
        }

        if ($this->standsIn($inboxId, $origin->actorId, $body)) {
            return true;
        }

        // The text only grows, so the longer one is the newer version.
        $copy = new MessageCopy(new Some($key), strlen($body), $writtenAt);

        $this->current->actingAs(
            $origin->actorId,
            fn (): MessageHeader => $this->inboxes->send($inboxId, $body, copy: new Some($copy)),
        );

        return true;
    }

    /**
     * Whether the newest message of the agent in the inbox holds these words already. A terminal shows the words of a
     * turn again when it starts anew, and by then nothing else may remember that they were written.
     */
    private function standsIn(string $inboxId, string $actorId, string $words): bool
    {
        $newest = MessageFilters::inInbox($inboxId)->last(self::SEARCHED_MESSAGES_LIMIT);

        return $this->inboxes->findMessages($newest)->values()
            ->filter(static fn (MessageContract $message): bool => $message->actorId === $actorId)
            ->take(-1)
            ->contains(static fn (MessageContract $message): bool => trim($message->body) === trim($words));
    }
}
