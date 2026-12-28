<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Domains\ActorIds;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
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
use Domain\Core\Inboxes\Attributes\WritesMessage;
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
        private ToolIndex $tools,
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
            $this->texts->noteTool(
                $origin,
                $call->writtenTexts(),
                $call->isWork(),
                $call->writtenAt(),
                $call->cameAt,
            );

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
        if (! $this->writesMessage($call)) {
            return;
        }

        $origins = $this->run->origin()->filter($this->deliveries->deliveredBy(?, $call));

        foreach ($origins as $origin) {
            if ($this->isReadByAgent($origin)) {
                $this->texts->noteReport($origin, $call->writtenTexts(), $call->cameAt);
            } else {
                $this->texts->noteReply($origin, $call->writtenTexts(), $call->cameAt);
            }
        }
    }

    /**
     * Whether the call is of a tool that writes messages, as no other tool can send a reply.
     */
    private function writesMessage(HookCall $call): bool
    {
        return $call->toolName
            ->filter(JournalTool::isNamed(...))
            ->map(JournalTool::nameOf(...))
            ->filter(fn (string $name): bool => in_array($name, $this->tools->namesWith(WritesMessage::class), true))
            ->isDefined();
    }

    /**
     * Whether another agent reads in the inbox the run works in.
     */
    private function isReadByAgent(RunOrigin $origin): bool
    {
        return InboxSubject::inboxIdOf($origin->subject)
            ->filterNot($this->isAmongUsers(?, $origin->actorId))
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
        if ($this->messagesOf($origin, $isOfStoppedTurn) === []) {
            return new None();
        }

        return InboxSubject::inboxIdOf($origin->subject)
            ->filter($this->isAmongUsers(?, $origin->actorId))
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
     * The texts that stay and stand in no message yet, by the message they come in: each has one of its own, and those
     * of a stopped turn share one. A text that is too long, or that holds replies, waits for the end of the turn.
     *
     * @param  RunOrigin  $origin
     * @param  bool  $isOfStoppedTurn
     * @return list<non-empty-list<string>>
     */
    private function messagesOf(RunOrigin $origin, bool $isOfStoppedTurn): array
    {
        $texts = $this->texts->stayingTextsOf($origin);

        if ($texts === []) {
            return [];
        }

        $messages = array_chunk($texts, 1);

        if ($isOfStoppedTurn || $this->awaitsStoppedText($origin)) {
            $messages = [$texts];
        }

        return array_values(array_filter($messages, $this->canBeMessage(...)));
    }

    /**
     * Whether a turn of the run was stopped and its text stands in no message yet.
     */
    private function awaitsStoppedText(RunOrigin $origin): bool
    {
        return $this->texts->stoppedTextOf($origin)
            ->filter(static fn (StoppedTextData $stopped): bool => $stopped->key->isEmpty())
            ->isDefined();
    }

    /**
     * Whether the texts can stand in a message together: not too long, and without replies.
     *
     * @param  list<string>  $texts
     * @return bool
     */
    private function canBeMessage(array $texts): bool
    {
        $body = implode("\n\n", $texts);

        return mb_strlen($body) <= CreateMessageData::BODY_LENGTH_LIMIT
            && $this->replies->textOf($body)->isOnly($body);
    }

    /**
     * The commands that write the texts as the agent, which then stand in messages; none for a text another message
     * took in while this write waited.
     *
     * @param  string  $inboxId
     * @param  RunOrigin  $origin
     * @param  bool  $isOfStoppedTurn
     * @return Generator<int, WriteShownTextCommand, mixed, list<string>> the texts it wrote
     */
    private function write(string $inboxId, RunOrigin $origin, bool $isOfStoppedTurn): Generator
    {
        $written = [];

        foreach ($this->messagesOf($origin, $isOfStoppedTurn) as $texts) {
            $writtenAt = $this->writtenAtOf($origin, $texts, $isOfStoppedTurn);
            $key = new Some($this->texts->sendKeyOf($origin, $texts));

            yield new WriteShownTextCommand(
                $origin->actorId,
                $inboxId,
                implode("\n\n", $texts),
                $writtenAt,
                $key,
                $isOfStoppedTurn,
            );

            $this->texts->noteStoppedMessage($origin, $texts, $key->get(), $writtenAt);

            array_push($written, ...$texts);
        }

        return $written;
    }

    /**
     * When the agent wrote the only text, or the first of several and of a stopped turn; none when unknown.
     *
     * @param  RunOrigin  $origin
     * @param  non-empty-list<string>  $texts
     * @param  bool  $isOfStoppedTurn
     * @return Option<CarbonImmutable>
     */
    private function writtenAtOf(RunOrigin $origin, array $texts, bool $isOfStoppedTurn): Option
    {
        $since = $this->texts->stayingSince($origin);

        if ($isOfStoppedTurn || count($texts) > 1) {
            return $since;
        }

        return $this->texts->writtenAtOf($origin, $texts[0])->orElse($since);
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

            yield new WriteShownTextCommand(
                $origin->actorId,
                $inboxId,
                $stopped->body(),
                $writtenAt,
                $stopped->key,
                isOfStoppedTurn: true,
            );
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
            && $this->replies->textOf($body)->isOnly($body)
            && MessageKeyFilter::allows($body);
    }

    /**
     * Whether no other agent is in the inbox.
     */
    public function isAmongUsers(string $inboxId, string $actorId): bool
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());
        $otherIds = array_values(array_diff($memberIds, [$actorId]));

        return Agent::query()->forActorIds($otherIds)->doesntExist();
    }
}
