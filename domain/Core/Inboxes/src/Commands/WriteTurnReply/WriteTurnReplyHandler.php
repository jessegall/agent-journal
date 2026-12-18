<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\WriteTurnReply;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\TaggedReplyParts;
use Domain\Core\Inboxes\Dto\TaggedReplyWords;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Replies\TaggedReply;

#[Handles(WriteTurnReplyCommand::class)]
final readonly class WriteTurnReplyHandler extends CommandHandler
{
    public function __construct(private TaggedReply $taggedReply) {}

    /**
     * Creates the actor's reply in the inbox once per turn from the words before the first reply command, and the answer
     * to the message each command names; gives the turn's reply, or the first answer when the words open with a command,
     * and none when the reply must answer a question and the turn was shown none.
     *
     * @param  WriteTurnReplyCommand  $command
     * @param  Inbox  $inbox
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @return Option<Message>
     */
    public function handle(
        WriteTurnReplyCommand $command,
        Inbox $inbox,
        DriverRun $run,
        Actor $actor,
        CreateMessageData $data,
    ): Option {
        $parts = $this->taggedReply->partsOf($data->body);
        $answers = $this->answersTo($parts->replies, $actor);
        $lead = self::leadOf($parts, $answers);

        if ($answers !== [] && Option::fromText(trim($lead))->isEmpty()) {
            return Some::create(array_first($answers));
        }

        $repliesTo = $command->repliesToMessageId->map($inbox->getMessage(...));
        $leadData = CreateMessageData::from(['body' => $lead]);

        return $inbox->addTurnReply($actor, $run, $repliesTo, $command->turnReplyIn($run), $leadData);
    }

    /**
     * The answers the reply commands gave, each at the position of its command; a command that names no message has none.
     *
     * @param  list<TaggedReplyWords>  $replies
     * @param  Actor  $actor
     * @return array<int, Message>
     */
    private function answersTo(array $replies, Actor $actor): array
    {
        $answers = [];

        foreach ($replies as $position => $reply) {
            foreach ($this->answerOf($actor, $reply) as $answer) {
                $answers[$position] = $answer;
            }
        }

        return $answers;
    }

    /**
     * The words that stay in the turn's own reply: those before the first command, and each command without an answer as it
     * was written.
     *
     * @param  TaggedReplyParts  $parts
     * @param  array<int, Message>  $answers
     * @return string
     */
    private static function leadOf(TaggedReplyParts $parts, array $answers): string
    {
        $unanswered = array_diff_key($parts->replies, $answers);

        return implode([$parts->lead, ...array_column($unanswered, 'written')]);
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
