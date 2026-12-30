<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\WriteTaggedWords;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CauseReader;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\MessageOrigin;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Replies\TaggedReplyWriter;
use Domain\Core\Inboxes\Support\HeldBackReplies;
use Generator;

#[Handles(WriteTaggedWordsCommand::class)]
final readonly class WriteTaggedWordsHandler extends CommandHandler
{
    public function __construct(private CauseReader $causes, private TaggedReplyWriter $replies) {}

    /**
     * Writes each block where it goes and the rest in the turn's inbox, without closing the turn.
     *
     * @param  WriteTaggedWordsCommand  $command
     * @param  Inbox  $inbox
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @return Generator<int, MentionLinker, mixed, void>
     */
    public function handle(
        WriteTaggedWordsCommand $command,
        Inbox $inbox,
        DriverRun $run,
        Actor $actor,
        CreateMessageData $data,
    ): Generator {
        $tagged = $command->taggedText();
        $targets = $this->replies->targetsOf($tagged->replies, $actor, $inbox);
        $chains = [];

        foreach ($this->replies->answeredBy($targets) as $answered) {
            array_push($chains, ...$answered->flatMap(static fn (Message $given): Option => $given->chain));
        }

        $origin = new MessageOrigin(
            workSubjects: $run->subjects(),
            chain: $this->causes->causeInRun($actor, $command->runId, $chains),
            sendKey: $command->key,
            writtenAt: $command->writtenAt,
        );

        $held = new HeldBackReplies();
        $written = $this->replies->write($tagged->replies, $targets, $inbox, $run, $actor, $origin, $held);
        $unwritten = array_diff_key($tagged->replies, $written, $held->places());
        $rest = $tagged->restWith(array_values($unwritten));

        foreach ($written as $message) {
            yield new MentionLinker($message->inbox_id, $message->id);
        }

        $isSent = $command->key->flatMap(
            static fn (string $key): Option => $inbox->messages()->sentAs($actor->actorId(), $key)->option(),
        )->isDefined();

        if ($isSent || Option::fromValue(trim($rest))->isEmpty()) {
            return;
        }

        $opening = $origin->opening($command->writtenForActorId);
        $words = CreateMessageData::new($rest);
        $message = $held->unlessHeldBack('rest', fn (): Option => new Some($inbox->addMessage($actor, $words, $opening)));

        foreach ($message as $opened) {
            yield new MentionLinker($inbox->id, $opened->id);
        }
    }
}
