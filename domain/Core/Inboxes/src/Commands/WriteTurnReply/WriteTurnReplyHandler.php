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
use Domain\Core\Inboxes\Dto\ReplyTurn;
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Domain\Core\Inboxes\Dto\TaggedReplyText;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Replies\TaggedReply;
use Illuminate\Http\UploadedFile;

#[Handles(WriteTurnReplyCommand::class)]
final readonly class WriteTurnReplyHandler extends CommandHandler
{
    public function __construct(private TaggedReply $taggedReply) {}

    /**
     * Creates the actor's reply in the inbox once per turn, and the reply to each message a command names; gives the
     * turn's reply, the first of the others when it has none, or none when it must settle a question and was shown none.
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
        $given = $command->repliesToMessageId->map($inbox->getMessage(...));
        $turn = new ReplyTurn($actor, $given, $command->turnReplyIn($run));
        $tagged = $this->taggedReply->textOf($data->body);
        $writtenReplies = $this->writtenRepliesTo($tagged->replies, $turn);

        $body = $this->turnBodyOf($tagged, $writtenReplies);

        if ($writtenReplies !== [] && self::isBlank($body, $data->files)) {
            return Some::create(array_first($writtenReplies));
        }

        return $inbox->addTurnReply(
            $actor,
            $run,
            $given,
            $turn->reply,
            CreateMessageData::new($body, files: $data->files),
        );
    }

    /**
     * Whether the message would hold no words and no files.
     *
     * @param  string  $body
     * @param  list<UploadedFile>  $files
     * @return bool
     */
    private static function isBlank(string $body, array $files): bool
    {
        return $files === [] && Option::fromValue(trim($body))->isEmpty();
    }

    /**
     * The replies the commands gave, each at the position of its command; a command that names no message, or one the actor
     * settled in an earlier turn, has none.
     *
     * @param  list<TaggedReplyBody>  $replies
     * @param  ReplyTurn  $turn
     * @return array<int, Message>
     */
    private function writtenRepliesTo(array $replies, ReplyTurn $turn): array
    {
        $writtenReplies = [];

        foreach ($replies as $position => $reply) {
            foreach ($this->writtenReplyOf($reply, $turn) as $writtenReply) {
                $writtenReplies[$position] = $writtenReply;
            }
        }

        return $writtenReplies;
    }

    /**
     * The words of the turn's reply: those before the first command, and those of each command without a reply.
     *
     * @param  TaggedReplyText  $tagged
     * @param  array<int, Message>  $writtenReplies
     * @return string
     */
    private function turnBodyOf(TaggedReplyText $tagged, array $writtenReplies): string
    {
        $unwritten = array_diff_key($tagged->replies, $writtenReplies);

        return implode([$tagged->lead, ...array_map($this->wordsOf(...), $unwritten)]);
    }

    /**
     * The words after the command when the message it names exists, and the command with them when it does not.
     */
    private function wordsOf(TaggedReplyBody $words): string
    {
        if ($this->messageNamedBy($words)->isDefined()) {
            return $words->body;
        }

        return $words->written;
    }

    /**
     * The reply the command gave, written to the message it names; none when that message does not exist or the actor
     * settled it in an earlier turn.
     *
     * @param  TaggedReplyBody  $words
     * @param  ReplyTurn  $turn
     * @return Option<Message>
     */
    private function writtenReplyOf(TaggedReplyBody $words, ReplyTurn $turn): Option
    {
        $message = $this->messageNamedBy($words)->filterNot($turn->isSettled(...));
        $data = CreateMessageData::new($words->body);

        return $message->map(
            static fn (Message $named): Message => $named->root->addTaggedReply($turn->actor, $named, $data),
        );
    }

    /**
     * The message the reply command names; none when it does not exist.
     *
     * @param  TaggedReplyBody  $words
     * @return Option<Message>
     */
    private function messageNamedBy(TaggedReplyBody $words): Option
    {
        $inbox = Inbox::query()->whereKey($words->inboxId)->option();

        return $inbox->flatMap(
            static fn (Inbox $found): Option => $found->firstMessagesNumbered($words->messageNumber),
        );
    }
}
