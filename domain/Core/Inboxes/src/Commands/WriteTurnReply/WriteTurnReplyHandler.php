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
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Domain\Core\Inboxes\Dto\TaggedReplyText;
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
        $tagged = $this->taggedReply->textOf($data->body);
        $writtenReplies = $this->writtenRepliesTo($tagged->replies, $actor);
        $lead = self::leadOf($tagged, $writtenReplies);

        if ($writtenReplies !== [] && Option::fromValue(trim($lead))->isEmpty()) {
            return Some::create(array_first($writtenReplies));
        }

        $repliesTo = $command->repliesToMessageId->map($inbox->getMessage(...));
        $leadData = CreateMessageData::from(['body' => $lead]);

        return $inbox->addTurnReply($actor, $run, $repliesTo, $command->turnReplyIn($run), $leadData);
    }

    /**
     * The answers the reply commands gave, each at the position of its command; a command that names no message has none.
     *
     * @param  list<TaggedReplyBody>  $replies
     * @param  Actor  $actor
     * @return array<int, Message>
     */
    private function writtenRepliesTo(array $replies, Actor $actor): array
    {
        $writtenReplies = [];

        foreach ($replies as $position => $reply) {
            foreach ($this->writtenReplyOf($actor, $reply) as $writtenReply) {
                $writtenReplies[$position] = $writtenReply;
            }
        }

        return $writtenReplies;
    }

    /**
     * The words that stay in the turn's own reply: those before the first command, and each command without an answer as it
     * was written.
     *
     * @param  TaggedReplyText  $tagged
     * @param  array<int, Message>  $writtenReplies
     * @return string
     */
    private static function leadOf(TaggedReplyText $tagged, array $writtenReplies): string
    {
        $unanswered = array_diff_key($tagged->replies, $writtenReplies);

        return implode([$tagged->lead, ...array_column($unanswered, 'written')]);
    }

    /**
     * The answer the reply command gave, written to the message it names; none when that message does not exist.
     *
     * @param  Actor  $actor
     * @param  TaggedReplyBody  $words
     * @return Option<Message>
     */
    private function writtenReplyOf(Actor $actor, TaggedReplyBody $words): Option
    {
        foreach (Inbox::query()->whereKey($words->inboxId)->option() as $target) {
            foreach ($target->firstMessagesNumbered($words->messageNumber) as $message) {
                $writtenReply = CreateMessageData::from(['body' => $words->body]);

                return Some::create($target->addTaggedReply($actor, $message, $writtenReply));
            }
        }

        return None::create();
    }
}
