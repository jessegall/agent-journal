<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Data\StoppedTextData;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\MessageKeyFilter;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Commands\WriteShownText\WriteShownTextCommand;
use Domain\Core\Inboxes\Contracts\ImportantTag;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps what an agent wrote in a turn that did not finish as its message, so nothing the user could read is lost.
 */
#[Scoped]
final readonly class ShownTextKeeper
{
    public function __construct(
        private ShownTextWriter $texts,
        private CommandBus $commands,
        private RunTextLog $log,
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
        private ImportantTag $important,
    ) {}

    /**
     * Writes the text of the run that stands in no message yet.
     *
     * @param  RunOrigin  $origin
     * @param  Option<CarbonImmutable>  $stoppedAt  when the turn was stopped; none when unknown
     * @return void
     */
    public function keep(RunOrigin $origin, Option $stoppedAt = new None()): void
    {
        $this->write($this->texts->batchesOfStopped($origin, $stoppedAt));
    }

    /**
     * Writes the last lines of the stopped turn into its message, unless a later stop took its place.
     *
     * @param  RunOrigin  $origin
     * @param  CarbonImmutable  $stoppedAt
     * @return bool whether no line of this stop is awaited any more; not while another process holds the texts
     */
    public function keepLastLines(RunOrigin $origin, CarbonImmutable $stoppedAt): bool
    {
        if (! $this->awaitsLinesOf($origin, $stoppedAt)) {
            return true;
        }

        $batches = $this->texts->batchesOfLastLines($origin);

        // A run outside a chat has no message its lines could go into.
        if ($batches === []) {
            $this->log->settleStoppedText($origin, isWritten: false);
        }

        $this->write($batches);

        return ! $this->awaitsLinesOf($origin, $stoppedAt);
    }

    /**
     * Whether lines of the turn stopped at that moment still go into its message.
     */
    private function awaitsLinesOf(RunOrigin $origin, CarbonImmutable $stoppedAt): bool
    {
        return $this->log->stoppedTextOf($origin)
            ->filterNot(static fn (StoppedTextData $stopped): bool => $stopped->isSettled)
            ->filter(static fn (StoppedTextData $stopped): bool => $stoppedAt->equalTo($stopped->stoppedAt))
            ->isDefined();
    }

    /**
     * Runs the commands of the batches at once.
     *
     * @param  list<AtomicCommandBatch>  $batches
     */
    private function write(array $batches): void
    {
        foreach ($batches as $batch) {
            foreach ($batch->steps as $message) {
                if ($message instanceof Command) {
                    $this->commands->dispatch($message);
                }
            }
        }
    }

    /**
     * Has the text of the run so far wait to be written, with the moment its turn was stopped. What an earlier stop still
     * awaited is written first.
     */
    public function hold(RunOrigin $origin, CarbonImmutable $stoppedAt): void
    {
        $this->write($this->texts->batchesOfLastLines($origin));

        $this->log->awaitLastLines($origin, $stoppedAt);

        $this->log->noteTool($origin, [], isWork: true, reportedAt: new Some($stoppedAt));
    }

    /**
     * Remembers when the turn was stopped, for a run that writes until it ends.
     */
    public function noteStop(RunOrigin $origin, CarbonImmutable $stoppedAt): void
    {
        $this->log->noteStop($origin, $stoppedAt);
    }

    /**
     * Whether what the reply closes with stands in the inbox already: the turn was stopped just as it was finished, and its
     * text was kept at the stop.
     */
    public function hasKept(string $inboxId, TurnReply $reply): bool
    {
        if ($this->runs->exists(DriverRunFilters::ofOrigin($reply->origin)->unstopped())) {
            return false;
        }

        $words = $reply->closingWords->getOrElse($reply->text());

        if (blank($words)) {
            return false;
        }

        $kept = trim($this->important->without($words));
        $filters = MessageFilters::inInbox($inboxId)->writtenWith($reply->origin->actorId, $kept);

        // Words that are called important stand there only as a message that is important too.
        if ($this->important->isIn($words)) {
            return $this->inboxes->messageExists($filters->calledImportant());
        }

        return $this->inboxes->messageExists($filters);
    }

    /**
     * Whether the reply holds words that a reply command sends somewhere.
     */
    public function isAddressed(TurnReply $reply): bool
    {
        return $this->texts->hasReplies($reply->text());
    }

    /**
     * Whether the agent wrote its user something after the message, such as what it wrote on the way; never in an inbox
     * with another agent, which waits for the answer itself.
     *
     * @param  string  $inboxId
     * @param  Actor  $agent
     * @param  Option<string>  $messageId
     * @return bool
     */
    public function isWrittenSince(string $inboxId, Actor $agent, Option $messageId = new None()): bool
    {
        if (! $this->texts->isAmongUsers($inboxId, $agent->actorId())) {
            return false;
        }

        return $messageId
            ->map(MessageFilters::inInbox($inboxId)->only(...))
            ->flatMap(fn (MessageFilters $asked): Option => Option::fromValue(
                $this->inboxes->findMessages($asked)->first(),
            ))
            ->map(static fn (MessageContract $asked): ChronologicalPosition => ChronologicalPosition::at(
                $asked->createdAt,
                $asked->id,
            ))
            ->map(MessageFilters::inInbox($inboxId)->writtenBy($agent)->after(...))
            ->filter($this->inboxes->messageExists(...))
            ->isDefined();
    }

    /**
     * Writes what the agent wrote on the way as messages of their own, each where it wrote it, and returns what is left
     * for its reply. That is all of it where another agent reads, and where one of the texts holds a key.
     */
    public function keepLines(string $inboxId, TurnReply $reply): string
    {
        $lines = array_slice($reply->texts, 0, -1);

        $isAmongUsers = $this->texts->isAmongUsers($inboxId, $reply->origin->actorId);

        $hasKey = ! array_all($lines, MessageKeyFilter::allows(...));

        if (! $isAmongUsers || $hasKey || array_any($lines, $this->texts->hasReplies(...))) {
            return $reply->text();
        }

        foreach ($lines as $line) {
            $writtenAt = $this->log->writtenAtOf($reply->origin, $line);
            $key = new Some($this->log->sendKeyOf($reply->origin, $line));

            $this->commands->dispatch(
                new WriteShownTextCommand(
                    $reply->origin->actorId,
                    $reply->origin->runId,
                    $inboxId,
                    $line,
                    $writtenAt,
                    $key,
                ),
            );
        }

        return array_last($reply->texts);
    }

    /**
     * When the agent began the last text of the reply, which places it in the inbox above what came in since; none when
     * nothing says so.
     *
     * @param  TurnReply  $reply
     * @return Option<CarbonImmutable>
     */
    public function writtenAtOf(TurnReply $reply): Option
    {
        return $this->log->writtenAtOf($reply->origin, array_last($reply->texts));
    }

    /**
     * Takes the text of the run off the screen, as the agent sent it in a message of its own.
     */
    public function withdraw(RunOrigin $origin): void
    {
        $this->log->withdraw($origin);
    }
}
