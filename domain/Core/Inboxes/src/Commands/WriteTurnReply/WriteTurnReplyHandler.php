<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\WriteTurnReply;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CauseReader;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Data\ChainData;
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
use Illuminate\Support\Collection;

#[Handles(WriteTurnReplyCommand::class)]
final readonly class WriteTurnReplyHandler extends CommandHandler
{
    public function __construct(private CauseReader $causes) {}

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

        $named = self::messagesNamedBy($tagged->replies);
        $writtenReplies = $this->writtenRepliesTo($tagged->replies, $named, $inbox, $run, $actor, $repliesToMessage);

        $chain = $this->causes->causeInRun($actor, $command->runId, self::chainsOf([$repliesToMessage, ...$named]));

        self::keepChain($writtenReplies, $chain);
        self::keepWork($writtenReplies, $run);

        $body = $this->turnBodyOf($tagged, $named, $writtenReplies);

        if ($writtenReplies !== [] && self::isBlank($body, $data->files)) {
            yield from self::mentionsOf($writtenReplies);

            return array_first($writtenReplies);
        }

        $reply = CreateMessageData::new($body, files: $data->files);

        $message = $inbox->addTurnReply($actor, $run, $repliesToMessage, $reply);

        self::keepChain([$message], $chain);
        self::keepWork([$message], $run);

        yield from self::mentionsOf([...$writtenReplies, $message]);

        return $message;
    }

    /**
     * What led to each of the messages the turn answers, for those with a cause.
     *
     * @param  array<int|string, Option<Message>>  $answered
     * @return list<ChainData>
     */
    private static function chainsOf(array $answered): array
    {
        $causes = [];

        foreach ($answered as $message) {
            array_push($causes, ...$message->flatMap(static fn (Message $given): Option => $given->chain));
        }

        return $causes;
    }

    /**
     * Keeps with each of the messages what led to them; nothing when a person started it all.
     *
     * @param  array<array-key, Message>  $messages
     * @param  Option<ChainData>  $found
     */
    private static function keepChain(array $messages, Option $found = new None()): void
    {
        foreach ($found as $cause) {
            foreach ($messages as $message) {
                if ($message->wasRecentlyCreated) {
                    $message->keepChain($cause);
                }
            }
        }
    }

    /**
     * Keeps with each of the messages every subject the turn counted for.
     *
     * @param  array<array-key, Message>  $messages
     * @param  DriverRun  $run
     */
    private static function keepWork(array $messages, DriverRun $run): void
    {
        foreach ($messages as $message) {
            if ($message->wasRecentlyCreated) {
                $message->keepWork($run->subjects());
            }
        }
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
     * @param  array<int|string, Option<Message>>  $named  the message each reply names, by its place
     * @param  Inbox  $inbox
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  Option<Message>  $given
     * @return array<int, Message>
     */
    private function writtenRepliesTo(
        array $replies,
        array $named,
        Inbox $inbox,
        DriverRun $run,
        Actor $actor,
        Option $given = new None(),
    ): array {
        $writtenReplies = [];

        foreach ($replies as $position => $reply) {
            foreach ($this->writtenReplyOf($reply, $named[$position], $inbox, $run, $actor, $given) as $writtenReply) {
                $writtenReplies[$position] = $writtenReply;
            }
        }

        return $writtenReplies;
    }

    /**
     * The words of the turn's reply: those before the first command, and those of each command without a reply.
     *
     * @param  TaggedReplyText  $tagged
     * @param  array<int|string, Option<Message>>  $named
     * @param  array<int, Message>  $writtenReplies
     * @return string
     */
    private function turnBodyOf(TaggedReplyText $tagged, array $named, array $writtenReplies): string
    {
        $unwritten = array_diff_key($tagged->replies, $writtenReplies);

        $words = array_map(
            static fn (TaggedReplyBody $reply, int|string $position): string => $named[$position]->isDefined()
                ? $reply->body
                : $reply->written,
            $unwritten,
            array_keys($unwritten),
        );

        return implode([$tagged->lead, ...$words]);
    }

    /**
     * The reply the command gave, written to the message it names; none when that message does not exist, or when it
     * is in the turn's own inbox and the actor settled it in an earlier turn.
     *
     * @param  TaggedReplyBody  $words
     * @param  Option<Message>  $named  the message the reply names, read beforehand
     * @param  Inbox  $inbox
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  Option<Message>  $given
     * @return Option<Message>
     */
    private function writtenReplyOf(
        TaggedReplyBody $words,
        Option $named,
        Inbox $inbox,
        DriverRun $run,
        Actor $actor,
        Option $given = new None(),
    ): Option {
        $message = $named->filterNot(
            static fn (Message $named): bool => $named->root->is($inbox) && $named->isSettledBefore($actor, $given),
        );

        $data = CreateMessageData::new($words->body);

        return $message->map(
            static fn (Message $named): Message => $named->root->addTaggedReply($actor, $run, $named, $data),
        );
    }

    /**
     * The message each tagged reply names, by its place, read with one query for the inboxes they name.
     *
     * @param  array<int|string, TaggedReplyBody>  $replies
     * @return array<int|string, Option<Message>>
     */
    private static function messagesNamedBy(array $replies): array
    {
        $inboxIds = array_values(
            array_unique(array_map(static fn (TaggedReplyBody $reply): string => $reply->inboxId, $replies)),
        );

        if ($inboxIds === []) {
            $inboxes = collect();
        } else {
            $inboxes = Inbox::query()->whereKey($inboxIds)->get()->keyBy('id');
        }

        return array_map(self::messageNamedBy(?, $inboxes), $replies);
    }

    /**
     * The message the tagged reply names; none when its inbox or the message is not there.
     *
     * @param  TaggedReplyBody  $reply
     * @param  Collection<string, Inbox>  $inboxes
     * @return Option<Message>
     */
    private static function messageNamedBy(TaggedReplyBody $reply, Collection $inboxes): Option
    {
        foreach (Option::fromValue($inboxes->get($reply->inboxId)) as $inbox) {
            return Option::fromValue($inbox->getMessages([$reply->messageId])->first());
        }

        return new None();
    }
}
