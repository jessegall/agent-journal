<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\MessageResource;
use PhpOption\None;
use PhpOption\Option;

/**
 * Writes what was said in a terminal chat's program in its inbox, as the one who said it, and records the others who
 * were present as readers so none of them starts a turn on it.
 */
final readonly class WriteTerminalMessage implements Job
{
    /**
     * @param  string  $writerId
     * @param  string  $inboxId
     * @param  string  $body
     * @param  list<string>  $readerIds  the actors that already have the message, as they heard it in the program
     * @param  bool  $isClosingWords  whether the agent wrote it as it asked to stop, so it can end its turn
     */
    public function __construct(
        public string $writerId,
        public string $inboxId,
        public string $body,
        public array $readerIds,
        public bool $isClosingWords = false,
    ) {}

    /**
     * Writes the message as the writer, as the reply of its turn when it closed a turn the journal let stop in this chat,
     * then has each reader read it.
     */
    public function handle(CurrentActor $current, CurrentRun $run, InboxesApi $inboxes): void
    {
        $data = CreateMessageData::from(['body' => $this->body]);
        $isTurnEnd = $this->isClosingWords && $run->isStopAccepted();
        $turn = $run->origin()->filter($this->isTurnInChat(...))->filter(static fn (): bool => $isTurnEnd);

        $message = $current->actingAs($this->writerId, fn () => $this->written($inboxes, $turn, $data));

        foreach ($this->readerIds as $readerId) {
            $current->actingAs($readerId, fn () => $inboxes->readMessages($this->inboxId, [$message->id]));
        }
    }

    /**
     * Whether the run is the writer's, working in this chat.
     */
    private function isTurnInChat(RunOrigin $origin): bool
    {
        return $origin->actorId === $this->writerId && $origin->subject === InboxSubject::of($this->inboxId);
    }

    /**
     * Writes the message: the reply of the turn when it ends one, an ordinary message otherwise.
     *
     * @param  InboxesApi  $inboxes
     * @param  Option<RunOrigin>  $turn
     * @param  CreateMessageData  $data
     * @return MessageResource
     */
    private function written(InboxesApi $inboxes, Option $turn, CreateMessageData $data): MessageResource
    {
        foreach ($turn as $origin) {
            return $inboxes->createTurnReply($this->inboxId, $origin, None::create(), $data);
        }

        return $inboxes->createMessage($this->inboxId, $data);
    }
}
