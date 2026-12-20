<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\WriteTurnReply;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Domain\Core\Inboxes\Dto\TaggedReplyText;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Generator;
use Illuminate\Http\UploadedFile;

#[Handles(WriteTurnReplyCommand::class)]
final readonly class WriteTurnReplyHandler extends CommandHandler
{
    /**
     * Creates the actor's reply in the inbox, and the reply to each message a command names; gives the turn's reply, or
     * the first of the others when it has none.
     *
     * @param  WriteTurnReplyCommand  $command
     * @param  Inbox  $inbox
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  Option<Message>  $repliesToMessage
     * @param  CreateMessageData  $data
     * @return Generator<int, MentionLinker, mixed, Message>
     */
    public function handle(
        WriteTurnReplyCommand $command,
        Inbox $inbox,
        DriverRun $run,
        Actor $actor,
        Option $repliesToMessage,
        CreateMessageData $data,
    ): Generator {
        $tagged = $repliesToMessage
            ->map(static fn (Message $given): TaggedReplyText => $command->taggedText()->inOneReplyTo($given->id))
            ->getOrCall($command->taggedText(...));

        $writtenReplies = $this->writtenRepliesTo($tagged->replies, $inbox, $run, $actor, $repliesToMessage);

        $body = $this->turnBodyOf($tagged, $writtenReplies);

        if ($writtenReplies !== [] && self::isBlank($body, $data->files)) {
            yield from self::mentionsOf($writtenReplies);

            return array_first($writtenReplies);
        }

        $reply = CreateMessageData::new($body, files: $data->files);

        $message = $inbox->addTurnReply($actor, $run, $repliesToMessage, $reply);

        yield from self::mentionsOf([...$writtenReplies, $message]);

        return $message;
    }

    /**
     * A look for the records each of the messages names.
     *
     * @param  array<array-key, Message>  $messages
     * @return Generator<int, MentionLinker, mixed, void>
     */
    private static function mentionsOf(array $messages): Generator
    {
        foreach ($messages as $message) {
            yield new MentionLinker($message->inbox_id, $message->id);
        }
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
     * The replies the commands gave, each at the position of its command; a command that names no message, or one of
     * the turn's own inbox the actor settled in an earlier turn, has none.
     *
     * @param  list<TaggedReplyBody>  $replies
     * @param  Inbox  $inbox
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  Option<Message>  $given
     * @return array<int, Message>
     */
    private function writtenRepliesTo(
        array $replies,
        Inbox $inbox,
        DriverRun $run,
        Actor $actor,
        Option $given = new None(),
    ): array {
        $writtenReplies = [];

        foreach ($replies as $position => $reply) {
            foreach ($this->writtenReplyOf($reply, $inbox, $run, $actor, $given) as $writtenReply) {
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
     * The reply the command gave, written to the message it names; none when that message does not exist, or when it
     * is in the turn's own inbox and the actor settled it in an earlier turn.
     *
     * @param  TaggedReplyBody  $words
     * @param  Inbox  $inbox
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  Option<Message>  $given
     * @return Option<Message>
     */
    private function writtenReplyOf(
        TaggedReplyBody $words,
        Inbox $inbox,
        DriverRun $run,
        Actor $actor,
        Option $given = new None(),
    ): Option {
        $message = $this->messageNamedBy($words)->filterNot(
            static fn (Message $named): bool => $named->root->is($inbox) && $named->isSettledBefore($actor, $given),
        );

        $data = CreateMessageData::new($words->body);

        return $message->map(
            static fn (Message $named): Message => $named->root->addTaggedReply($actor, $run, $named, $data),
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
            static fn (Inbox $found): Option => Option::fromValue($found->getMessages([$words->messageId])->first()),
        );
    }
}
