<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\RunDeliveries;
use Domain\Core\Agents\Commands\WriteShownText\WriteShownTextCommand;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Replies\TaggedReply;
use Generator;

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
     * @return list<AtomicCommandBatch>
     */
    public function batchesOfStopped(RunOrigin $origin): array
    {
        $this->texts->noteTool($origin, [], isWork: true);

        return [...$this->batchOf($origin)];
    }

    /**
     * Lets go of the texts that waited when the call sent a reply in the inbox the current run works in.
     */
    public function dropReplaced(HookCall $call): void
    {
        $origins = $this->run->origin()->filter($this->deliveries->deliveredBy(?, $call));

        foreach ($origins as $origin) {
            $this->texts->noteReply($origin, $call->writtenTexts());
        }
    }

    /**
     * The write of the run's texts that stay, in the inbox it works in.
     *
     * @param  RunOrigin  $origin
     * @return Option<AtomicCommandBatch>
     */
    private function batchOf(RunOrigin $origin): Option
    {
        if ($this->unwrittenTextOf($origin)->isEmpty()) {
            return new None();
        }

        return InboxSubject::inboxIdOf($origin->subject)
            ->filter($this->isWithoutOtherAgents(?, $origin->actorId))
            ->filterNot($this->outsiders->isIn(...))
            ->map($this->batchIn(?, $origin));
    }

    /**
     * The write of the run's texts that stay in the inbox, while no one else writes them.
     */
    private function batchIn(string $inboxId, RunOrigin $origin): AtomicCommandBatch
    {
        $steps = $this->texts->whileLocked($origin, fn (): Generator => $this->write($inboxId, $origin));

        return new AtomicCommandBatch($steps);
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
     * @return Generator<int, WriteShownTextCommand>
     */
    private function write(string $inboxId, RunOrigin $origin): Generator
    {
        $texts = $this->texts->stayingTextsOf($origin);

        foreach ($this->unwrittenTextOf($origin) as $text) {
            $writtenAt = $this->texts->stayingSince($origin);
            $key = new Some($this->texts->sendKeyOf($origin, $texts));

            yield new WriteShownTextCommand($origin->actorId, $inboxId, $text, $writtenAt, $key);

            $this->texts->markWritten($origin, $texts);
        }
    }

    /**
     * Whether the agent is the only one in the inbox.
     */
    private function isWithoutOtherAgents(string $inboxId, string $actorId): bool
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $inbox = $this->inboxes->findMany($filters)->get($inboxId);

        $members = Option::fromValue($inbox)
            ->map(static fn (InboxContract $record): array => $record->memberActorIds())
            ->getOrElse([]);

        $otherIds = array_values(array_diff($members, [$actorId]));

        return Agent::query()->forActorIds($otherIds)->doesntExist();
    }
}
