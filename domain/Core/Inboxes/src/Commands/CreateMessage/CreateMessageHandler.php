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
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Dto\MessageOrigin;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Support\WriterWork;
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

                if ($command->isOnScreen) {
                    $message->growWith($text, $command->sendRevision);
                } else {
                    $message->reviseFromBrowser($text, $command->sendRevision);
                }

                return $message;
            }
        }

        $answered = $repliesToMessage->flatMap(static fn (Message $given): Option => $given->chain);

        $origin = new MessageOrigin(
            workSubjects: $this->work->subjects(),
            chain: $this->causes->causeOf($actor, [...$answered]),
            revision: $command->sendRevision,
            sendKey: $command->sendKey,
            writtenAt: self::shownAt($command, $inbox, $actor),
        );

        $message = $inbox->addMessage($actor, $repliesToMessage, $data, $origin);

        $delivery = $command->deliveryRequestId
            ->filterNot(static fn (): bool => self::leavesNewestOpen($inbox, $actor, $repliesToMessage));

        foreach ($delivery as $requestId) {
            $subject = RecordReference::to(Inbox::class, $command->inboxId)->toText();

            $this->deliveries->record($requestId, $subject);
        }

        yield new MentionLinker($command->inboxId, $message->id);

        return $message;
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

    /**
     * Where the message stands between the others; none for the end.
     *
     * @param  CreateMessageCommand  $command
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @return Option<CarbonInterface>
     */
    private static function shownAt(CreateMessageCommand $command, Inbox $inbox, Actor $actor): Option
    {
        if ($command->isOnScreen) {
            return $command->writtenAt;
        }

        return $command->writtenAt->map($inbox->shownTimeFor($actor, ?));
    }
}
