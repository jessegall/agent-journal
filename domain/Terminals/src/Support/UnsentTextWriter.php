<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Contracts\MessagePreparation;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Writes what the agent of a terminal chat wrote in its turn so far as its message, before someone else's message comes
 * in, so each stands in the chat where it was written. Texts too long for one message wait for the end of the turn.
 */
final readonly class UnsentTextWriter implements MessagePreparation
{
    public function __construct(
        private CurrentActor $current,
        private RunTextLog $texts,
        private InboxesApi $inboxes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepare(string $inboxId): void
    {
        $origins = TerminalChat::query()->with('driverRun')->named($inboxId)->option()
            ->flatMap(static fn (TerminalChat $chat): Option => Option::fromValue($chat->driverRun))
            ->map(static fn (DriverRun $run): RunOrigin => $run->origin())
            ->filterNot(fn (RunOrigin $origin): bool => $origin->actorId === $this->current->actor()->actorId());

        foreach ($origins as $origin) {
            $this->writeTextsOf($origin, $inboxId);
        }
    }

    /**
     * Writes the texts of the run that stand in no message yet as one message of its agent.
     */
    private function writeTextsOf(RunOrigin $origin, string $inboxId): void
    {
        $this->texts->writeUnwritten($origin, function (array $texts) use ($origin, $inboxId): bool {
            $body = implode("\n\n", $texts);

            if (mb_strlen($body) > CreateMessageData::BODY_LENGTH_LIMIT) {
                return false;
            }

            $this->current->actingAs($origin->actorId, fn (): MessageHeader => $this->inboxes->send($inboxId, $body));

            return true;
        });
    }
}
