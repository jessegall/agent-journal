<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Ids;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Commands\TurnCompactionMark\TurnCompactionMarkCommand;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Str;

/**
 * Writes the line across a chat that shows a compaction of its agent, from its start to its end.
 */
final readonly class CompactionLine
{
    public function __construct(
        private CommandBus $commands,
        private ToolMarkReader $marks,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Draws the line of a compaction that starts.
     */
    public function start(RunOrigin $origin): void
    {
        $this->write($origin, ToolMarkReader::COMPACTING);
    }

    /**
     * Shows a compaction as done: on its own line, or on a new one when a message was written since it started. A
     * compaction that is shown as done already, with nothing written since, stays as it is.
     */
    public function finish(RunOrigin $origin): void
    {
        foreach (InboxSubject::inboxIdOf($origin->subject) as $inboxId) {
            foreach (ChatMark::query()->compactionLines($inboxId, $origin->runId)->option() as $line) {
                $isDone = $line->isOfKey(ToolMarkReader::COMPACT);
                $isRunning = $line->isOfKey(ToolMarkReader::COMPACTING);
                $wasSaidSince = $this->wasSaidSince($line, $isDone);

                if ($isDone && ! $wasSaidSince) {
                    return;
                }

                if ($isRunning && ! $wasSaidSince) {
                    $this->turn($line, ToolMarkReader::COMPACT);

                    return;
                }

                if ($isRunning) {
                    $this->turn($line, ToolMarkReader::COMPACTION_LEFT);
                }
            }

            $this->write($origin, ToolMarkReader::COMPACT);
        }
    }

    /**
     * Stops the spinner of a compaction that never came to its end.
     */
    public function leave(RunOrigin $origin): void
    {
        foreach (InboxSubject::inboxIdOf($origin->subject) as $inboxId) {
            foreach (ChatMark::query()->compactionLines($inboxId, $origin->runId)->option() as $line) {
                if ($line->isOfKey(ToolMarkReader::COMPACTING)) {
                    $this->turn($line, ToolMarkReader::COMPACTION_LEFT);
                }
            }
        }
    }

    /**
     * Whether a message was written since the line was drawn, or since it was last changed.
     */
    private function wasSaidSince(ChatMark $line, bool $sinceChange): bool
    {
        $time = $sinceChange ? $line->updated_at : $line->created_at;
        $filters = MessageFilters::inInbox($line->inbox_id)->since($time)->first(1);

        return count($this->inboxes->findMessages($filters, new Ids())) > 0;
    }

    /**
     * Shows the line as another stage of the compaction.
     */
    private function turn(ChatMark $line, string $key): void
    {
        $this->commands->dispatch(new TurnCompactionMarkCommand($line->id, $key));
    }

    /**
     * Writes a new line with the stage of the compaction.
     */
    private function write(RunOrigin $origin, string $key): void
    {
        $source = new MarkSource($origin, self::class, $key, MarkStep::Lifecycle, (string) Str::ulid());

        foreach ($this->marks->commandOf($source, $key, new MarkContent()) as $command) {
            $this->commands->dispatch($command);
        }
    }
}
