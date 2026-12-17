<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateTurnReply;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\TaggedReplyWords;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Replies\TaggedReply;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[Handles(CreateTurnReplyCommand::class)]
final readonly class CreateTurnReplyHandler extends CommandHandler
{
    public function __construct(private TaggedReply $taggedReply) {}

    /**
     * Creates the actor's reply in the inbox once per turn, or, for final words that open with the reply command, the
     * answer to the message they name; none when the reply must answer a question and the turn was shown none.
     *
     * @param  CreateTurnReplyCommand  $command
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @return Option<Message>
     */
    public function handle(CreateTurnReplyCommand $command, Inbox $inbox, Actor $actor, CreateMessageData $data): Option
    {
        $words = $this->taggedReply->read($data->body);
        $tagged = $words->flatMap(fn (TaggedReplyWords $read): Option => $this->answerOf($actor, $read));

        if ($tagged->isDefined()) {
            return $tagged;
        }

        $repliesTo = $command->repliesToMessageId->map($inbox->getMessage(...));
        $turn = $command->turnId->map($command->turnReplyOf(...));

        return $inbox->addTurnReply($actor, $command->origin, $repliesTo, $turn, $data);
    }

    /**
     * The answer the reply command gave, written to the message it names; none when that message does not exist.
     *
     * @return Option<Message>
     */
    private function answerOf(Actor $actor, TaggedReplyWords $words): Option
    {
        foreach (Inbox::query()->whereKey($words->inboxId)->option() as $target) {
            foreach ($target->firstMessagesNumbered($words->messageNumber) as $message) {
                $answer = CreateMessageData::from(['body' => $words->body]);

                return Some::create($target->addTaggedReply($actor, $message, $answer));
            }
        }

        return None::create();
    }
}
