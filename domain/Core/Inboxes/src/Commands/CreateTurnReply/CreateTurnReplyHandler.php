<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateTurnReply;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\TaggedReplyWords;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Replies\TaggedReply;

#[Handles(CreateTurnReplyCommand::class)]
final readonly class CreateTurnReplyHandler extends CommandHandler
{
    public function __construct(private TaggedReply $taggedReply) {}

    /**
     * Creates the actor's reply in the inbox once per turn from the words before the first reply command, and the answer
     * to the message each command names; gives the turn's reply, or the first answer when the words open with a command,
     * and none when the reply must answer a question and the turn was shown none.
     *
     * @param  CreateTurnReplyCommand  $command
     * @param  Inbox  $inbox
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @return Option<Message>
     */
    public function handle(
        CreateTurnReplyCommand $command,
        Inbox $inbox,
        DriverRun $run,
        Actor $actor,
        CreateMessageData $data,
    ): Option {
        $parts = $this->taggedReply->partsOf($data->body);
        $lead = $parts->lead;
        $answers = [];

        foreach ($parts->replies as $reply) {
            $answer = $this->answerOf($actor, $reply);

            if ($answer->isDefined()) {
                $answers[] = $answer->get();
            } else {
                $lead .= $reply->written;
            }
        }

        if (Option::fromText(trim($lead))->isEmpty() && $answers !== []) {
            return Some::create($answers[0]);
        }

        $repliesTo = $command->repliesToMessageId->map($inbox->getMessage(...));
        $turn = $command->turnReplyIn($run);
        $leadData = CreateMessageData::from(['body' => $lead]);

        return $inbox->addTurnReply($actor, $run, $repliesTo, $turn, $leadData);
    }

    /**
     * The answer the reply command gave, written to the message it names; none when that message does not exist.
     *
     * @param  Actor  $actor
     * @param  TaggedReplyWords  $words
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
