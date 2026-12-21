<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Commands\WriteShownText\WriteShownTextCommand;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Replies\TaggedReply;
use Generator;

/**
 * Writes what an agent showed since its last message, so the text stands in the chat where it was written. Another agent
 * is not disturbed by such a line: in an inbox with more agents, and for a text that answers a message by a command, it
 * waits for the end of the turn.
 */
final readonly class ShownTextWriter
{
    public function __construct(
        private CurrentRun $run,
        private RunTextLog $texts,
        private InboxesApi $inboxes,
        private TaggedReply $replies,
    ) {}

    /**
     * The write of the texts of the current run that stand in no message yet; none when there are none, or when they
     * wait for the end of the turn.
     *
     * @param  array<string, string>  $told  the texts the driver told of with its tool, by the driver's id of each
     * @param  Option<CarbonInterface>  $writtenAt  when the last of those was written, which is where the message stands
     * @return list<AtomicCommandBatch>
     */
    public function batchesOf(array $told, Option $writtenAt = new None()): array
    {
        return [...$this->run->origin()->flatMap(
            fn (RunOrigin $origin): Option => $this->batchOf($origin, $told, $writtenAt),
        )];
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
        return [...$this->batchOf($origin, [])];
    }

    /**
     * The write of the run's texts, in the inbox it works in.
     *
     * @param  RunOrigin  $origin
     * @param  array<string, string>  $told
     * @param  Option<CarbonInterface>  $writtenAt
     * @return Option<AtomicCommandBatch>
     */
    private function batchOf(RunOrigin $origin, array $told, Option $writtenAt = new None()): Option
    {
        $text = Option::fromValue(implode("\n\n", $this->texts->textsWith($origin, $told)))
            ->filter(static fn (string $body): bool => mb_strlen($body) <= CreateMessageData::BODY_LENGTH_LIMIT)
            ->filterNot(fn (string $body): bool => $this->replies->textOf($body)->replies !== []);

        if ($text->isEmpty()) {
            return $text;
        }

        return InboxSubject::inboxIdOf($origin->subject)
            ->filter(fn (string $inboxId): bool => $this->isWithoutOtherAgents($inboxId, $origin->actorId))
            ->map(fn (string $inboxId): AtomicCommandBatch => new AtomicCommandBatch(
                $this->write($inboxId, $text->get(), $origin, $told, $writtenAt),
            ));
    }

    /**
     * The command that writes the text as the agent, which then stands in a message.
     *
     * @param  string  $inboxId
     * @param  string  $text
     * @param  RunOrigin  $origin
     * @param  array<string, string>  $told
     * @param  Option<CarbonInterface>  $writtenAt
     * @return Generator<int, WriteShownTextCommand>
     */
    private function write(
        string $inboxId,
        string $text,
        RunOrigin $origin,
        array $told,
        Option $writtenAt,
    ): Generator {
        yield new WriteShownTextCommand($origin->actorId, $inboxId, $text, $writtenAt);

        $this->texts->markWritten($origin, $told);
    }

    /**
     * Whether the agent is the only one in the inbox.
     */
    private function isWithoutOtherAgents(string $inboxId, string $actorId): bool
    {
        $otherIds = array_values(array_diff($this->inboxes->memberActorIds($inboxId), [$actorId]));

        return Agent::query()->forActorIds($otherIds)->doesntExist();
    }
}
