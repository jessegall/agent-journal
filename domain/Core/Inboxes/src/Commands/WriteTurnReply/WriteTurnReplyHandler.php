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
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\MessageOrigin;
use Domain\Core\Inboxes\Dto\TaggedReplyText;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Replies\TaggedReplyWriter;
use Domain\Core\Inboxes\Support\HeldBackReplies;
use Generator;
use Illuminate\Http\UploadedFile;

#[Handles(WriteTurnReplyCommand::class)]
final readonly class WriteTurnReplyHandler extends CommandHandler
{
    public function __construct(private CauseReader $causes, private TaggedReplyWriter $replies) {}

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

        $targets = $this->replies->targetsOf($tagged->replies, $actor, $inbox);
        $named = $this->replies->answeredBy($targets);

        $origin = new MessageOrigin(
            workSubjects: $run->subjects(),
            chain: $this->causes->causeInRun($actor, $command->runId, self::chainsOf([$repliesToMessage, ...$named])),
            writtenAt: $command->writtenAt,
            turnIds: $command->turnIds,
        );

        $held = new HeldBackReplies();

        $writtenReplies = $this->replies->write(
            $tagged->replies,
            $targets,
            $inbox,
            $run,
            $actor,
            $origin,
            $held,
            $repliesToMessage,
        );

        $unwritten = array_diff_key($tagged->replies, $writtenReplies, $held->places());
        $body = $tagged->restWith(array_values($unwritten));
        $hadReplies = $writtenReplies !== [] || ! $held->isEmpty();

        if ($hadReplies && self::isBlank($body, $data->files)) {
            yield from self::mentionsOf($writtenReplies);

            return $held->firstOf($writtenReplies);
        }

        $reply = CreateMessageData::new($body, files: $data->files);

        $message = $held->unlessHeldBack(
            'turn',
            fn (): Option => new Some($inbox->addTurnReply($actor, $run, $reply, $origin, $repliesToMessage)),
        );

        $written = [...$writtenReplies, ...$message];

        yield from self::mentionsOf($written);

        return $message->getOrCall(fn (): Message => $held->firstOf($writtenReplies));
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
}
