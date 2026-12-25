<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Domains\ActorIds;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Data\StoppedTextData;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\MessageKeyFilter;
use App\Engine\Sessions\RunDeliveries;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Commands\WriteShownText\WriteShownTextCommand;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\TaggedReply;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxMemberFilters;
use Generator;
use Illuminate\Database\DatabaseManager;

/**
 * Writes what an agent showed since its last message, so the text stands in the inbox where it was written, unless its
 * reply follows right after. A line that disturbs another agent, or a text that holds replies, waits for the turn's end;
 * in a chat with someone of another journal none is written.
 */
final readonly class ShownTextWriter
{
    public function __construct(
        private CurrentRun $run,
        private RunTextLog $texts,
        private InboxesApi $inboxes,
        private TaggedReply $replies,
        private RunDeliveries $deliveries,
        private OutsiderReader $outsiders,
        private DatabaseManager $database,
    ) {}

    /**
     * The write of what the current run wrote before the tool the call requests and stands in no message yet. Before a tool
     * of the journal, or one that finds it, the newest text waits, as the reply that may follow says the same.
     *
     * @param  HookCall  $call
     * @return list<AtomicCommandBatch>
     */
    public function batchesBefore(HookCall $call): array
    {
        foreach ($this->run->origin() as $origin) {
            $this->texts->noteTool($origin, $call->writtenTexts(), $call->isWork(), $call->writtenAt());

            return [...$this->batchOf($origin)];
        }

        return [];
    }

    /**
     * The write of what the run wrote so far and stands in no message yet, as its turn is stopped halfway; none when
     * there is nothing.
     *
     * @param  RunOrigin  $origin
     * @param  Option<CarbonImmutable>  $stoppedAt  when it was stopped, which places a text of an unknown time
     * @return list<AtomicCommandBatch>
     */
    public function batchesOfStopped(RunOrigin $origin, Option $stoppedAt = new None()): array
    {
        $this->texts->noteTool($origin, [], isWork: true, reportedAt: $stoppedAt);

        return [...$this->batchOf($origin, isOfStoppedTurn: true)];
    }

    /**
     * The write of the last lines of the stopped turn into its message, which is written whole again and so grows where it
     * stands. A line that comes in after this is a text of its own.
     *
     * @param  RunOrigin  $origin
     * @return list<AtomicCommandBatch>
     */
    public function batchesOfLastLines(RunOrigin $origin): array
    {
        return [...InboxSubject::inboxIdOf($origin->subject)->map($this->lastLinesIn(?, $origin))];
    }

    /**
     * The write of the last lines into the message in the inbox, while no one else writes the texts of the run.
     */
    private function lastLinesIn(string $inboxId, RunOrigin $origin): AtomicCommandBatch
    {
        $steps = $this->texts->whileLocked($origin, fn (): Generator => $this->writeLastLines($inboxId, $origin));

        return new AtomicCommandBatch($steps);
    }

    /**
     * Lets go of the texts that waited when the call sent a reply in the inbox the current run works in, and of all of
     * them when another agent reads there.
     */
    public function dropReplaced(HookCall $call): void
    {
        $origins = $this->run->origin()->filter($this->deliveries->deliveredBy(?, $call));

        foreach ($origins as $origin) {
            if ($this->isReadByAgent($origin)) {
                $this->texts->noteReport($origin, $call->writtenTexts());
            } else {
                $this->texts->noteReply($origin, $call->writtenTexts());
            }
        }
    }

    /**
     * Whether another agent reads in the inbox the run works in.
     */
    private function isReadByAgent(RunOrigin $origin): bool
    {
        return InboxSubject::inboxIdOf($origin->subject)
            ->filterNot($this->isWithoutOtherAgents(?, $origin->actorId))
            ->isDefined();
    }

    /**
     * The write of the run's texts that stay, in the inbox it works in.
     *
     * @param  RunOrigin  $origin
     * @param  bool  $isOfStoppedTurn
     * @return Option<AtomicCommandBatch>
     */
    private function batchOf(RunOrigin $origin, bool $isOfStoppedTurn = false): Option
    {
        if ($this->unwrittenTextOf($origin)->isEmpty()) {
            return new None();
        }

        return InboxSubject::inboxIdOf($origin->subject)
            ->filter($this->isWithoutOtherAgents(?, $origin->actorId))
            ->filterNot($this->outsiders->isIn(...))
            ->map($this->batchIn(?, $origin, $isOfStoppedTurn));
    }

    /**
     * The write of the run's texts that stay in the inbox, while no one else writes them.
     */
    private function batchIn(string $inboxId, RunOrigin $origin, bool $isOfStoppedTurn): AtomicCommandBatch
    {
        $steps = $this->write($inboxId, $origin, $isOfStoppedTurn);

        return new AtomicCommandBatch($this->writeThenMark($origin, $steps));
    }

    /**
     * What stays and stands in no message yet, as one text; none when there is nothing, when it is too long for a message,
     * or when it holds replies, which wait for the end of the turn.
     *
     * @param  RunOrigin  $origin
     * @return Option<string>
     */
    private function unwrittenTextOf(RunOrigin $origin): Option
    {
        return Option::fromValue(implode("\n\n", $this->texts->stayingTextsOf($origin)))
            ->filter(static fn (string $body): bool => mb_strlen($body) <= CreateMessageData::BODY_LENGTH_LIMIT)
            ->filterNot(fn (string $body): bool => $this->replies->textOf($body)->replies !== []);
    }

    /**
     * The command that writes the text as the agent, which then stands in a message; none when another message took the
     * text in while this write waited.
     *
     * @param  string  $inboxId
     * @param  RunOrigin  $origin
     * @param  bool  $isOfStoppedTurn
     * @return Generator<int, WriteShownTextCommand, mixed, list<string>> the texts it wrote
     */
    private function write(string $inboxId, RunOrigin $origin, bool $isOfStoppedTurn): Generator
    {
        $texts = $this->texts->stayingTextsOf($origin);

        foreach ($this->unwrittenTextOf($origin) as $text) {
            $writtenAt = $this->texts->stayingSince($origin);
            $key = new Some($this->texts->sendKeyOf($origin, $texts));

            yield new WriteShownTextCommand(
                $origin->actorId,
                $inboxId,
                $text,
                $writtenAt,
                $key,
                $isOfStoppedTurn,
            );

            $this->texts->noteStoppedMessage($origin, $texts, $key->get(), $writtenAt);

            return $texts;
        }

        return [];
    }

    /**
     * The command that writes the message of the stopped turn again when it grew, and then ends the wait for its lines.
     *
     * @param  string  $inboxId
     * @param  RunOrigin  $origin
     * @return Generator<int, WriteShownTextCommand>
     */
    private function writeLastLines(string $inboxId, RunOrigin $origin): Generator
    {
        $grown = $this->texts->stoppedTextOf($origin)
            ->filter(static fn (StoppedTextData $stopped): bool => $stopped->hasGrown())
            ->filter(fn (StoppedTextData $stopped): bool => $this->isMessage($stopped->body()));

        foreach ($grown as $stopped) {
            $writtenAt = $stopped->writtenAt->map(CarbonImmutable::parse(...));

            yield new WriteShownTextCommand($origin->actorId, $inboxId, $stopped->body(), $writtenAt, $stopped->key);
        }

        $this->texts->settleStoppedText($origin, $grown->isDefined());
    }

    /**
     * Goes through the steps of the write while no one else writes the texts of the run. The texts count as written once
     * their message is kept for good, so one whose write is undone comes with the next.
     *
     * @param  RunOrigin  $origin
     * @param  Generator<int, WriteShownTextCommand, mixed, list<string>>  $steps
     * @return Generator<int, WriteShownTextCommand>
     */
    private function writeThenMark(RunOrigin $origin, Generator $steps): Generator
    {
        $isFree = yield from $this->texts->whileLocked($origin, static function () use ($steps): Generator {
            yield from $steps;
        });

        if ($isFree) {
            $written = $steps->getReturn();

            $this->database->connection()->afterCommit(fn () => $this->markWritten($origin, $written));
        }
    }

    /**
     * Keeps that the texts stand in a message, while no one else writes the texts of the run.
     *
     * @param  RunOrigin  $origin
     * @param  list<string>  $written
     */
    private function markWritten(RunOrigin $origin, array $written): void
    {
        foreach ($this->texts->whileLocked($origin, static fn (): array => [$written]) as $texts) {
            $this->texts->markWritten($origin, $texts);
        }
    }

    /**
     * Whether the text can stand in a message as it is: not too long, and without replies or an access key.
     */
    private function isMessage(string $body): bool
    {
        return mb_strlen($body) <= CreateMessageData::BODY_LENGTH_LIMIT
            && $this->replies->textOf($body)->replies === []
            && MessageKeyFilter::allows($body);
    }

    /**
     * Whether the agent is the only one in the inbox.
     */
    private function isWithoutOtherAgents(string $inboxId, string $actorId): bool
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());
        $otherIds = array_values(array_diff($memberIds, [$actorId]));

        return Agent::query()->forActorIds($otherIds)->doesntExist();
    }
}
