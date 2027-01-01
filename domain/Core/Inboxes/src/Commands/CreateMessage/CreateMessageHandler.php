<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateMessage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CauseReader;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\RunDeliveries;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Dto\MessageOrigin;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use App\Engine\Sessions\WriterWork;
use Generator;

#[Handles(CreateMessageCommand::class)]
final readonly class CreateMessageHandler extends CommandHandler
{
    public function __construct(
        private CauseReader $causes,
        private RunDeliveries $deliveries,
        private WriterWork $work,
    ) {}

    /**
     * Creates the actor's message in the inbox with the next number, and looks for the records it names afterwards.
     *
     * @param  CreateMessageCommand  $command
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @param  Option<Message>  $repliesToMessage
     * @return Generator<int, MentionLinker, mixed, Message>
     */
    public function handle(
        CreateMessageCommand $command,
        Inbox $inbox,
        Actor $actor,
        CreateMessageData $data,
        Option $repliesToMessage = new None(),
    ): Generator {
        foreach ($command->sendKey as $key) {
            $sent = $inbox->messages()->sentAs($actor->actorId(), $key)->option();

            foreach ($sent as $message) {
                $text = UpdateMessageData::new($data->body);

                if ($command->isGrowing) {
                    $message->growWith($text, $command->sendRevision, $command->guarding);
                } else {
                    $message->reviseFromBrowser($text, $command->sendRevision, $command->guarding);
                }

                return $message;
            }
        }

        $answered = $repliesToMessage->flatMap(static fn (Message $given): Option => $given->chain);

        $origin = new MessageOrigin(
            workSubjects: array_values(array_unique([...$this->work->subjects(), ...$command->workSubjects])),
            chain: $this->causes->causeOf($actor, [...$answered]),
            revision: $command->sendRevision,
            sendKey: $command->sendKey,
            writtenAt: $command->writtenAt,
            bulkId: $command->bulkId,
            guarding: $command->guarding,
            writtenForActorId: $command->writtenForActorId,
            isNarration: $command->isNarration,
            isFromPage: $command->isFromPage,
            seenIds: $command->seenIds,
            turnIds: $command->turnIds,
        );

        $message = $inbox->addMessage($actor, $data, $origin, $repliesToMessage);

        if (! self::leavesNewestOpen($inbox, $actor, $repliesToMessage)) {
            $this->recordDelivery($command);
        }

        yield new MentionLinker($command->inboxId, $message->id);

        return $message;
    }

    /**
     * Records that the tool call of the message delivered to its inbox.
     */
    private function recordDelivery(CreateMessageCommand $command): void
    {
        $subject = RecordReference::to(Inbox::class, $command->inboxId)->toText();

        foreach ($command->deliveryRequestId as $requestId) {
            $this->deliveries->record($requestId, $subject);
        }

        foreach ($command->deliveryCallId as $callId) {
            $this->deliveries->keep($callId, $subject);
        }
    }

    /**
     * Whether the message answers an earlier one than the newest its writer has read, so what the writer says next may
     * answer that one.
     *
     * @param  Inbox  $inbox
     * @param  Actor  $writer
     * @param  Option<Message>  $answered
     * @return bool
     */
    private static function leavesNewestOpen(Inbox $inbox, Actor $writer, Option $answered = new None()): bool
    {
        return $answered->filter($inbox->hasNewerReadBy($writer, ?))->isDefined();
    }
}
