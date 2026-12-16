<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\Dto\PreparedStart;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use App\Engine\Sessions\PreparedStartStore;
use App\Http\Pages\Enums\MarkStep;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Support\MarkRegistry;

/**
 * Marks each allowed session start in the chat of its run, with the exact reply it was sent, and a compaction before
 * the start that follows it as a line of its own.
 */
final readonly class MarkSessionStart implements DisplayOnly
{
    public function __construct(
        private PreparedStartStore $starts,
        private CommandBus $commands,
        private MarkRegistry $marks,
    ) {}

    /**
     * Writes the compaction line when the start follows one, then the start, even for an empty reply.
     */
    public function handle(SessionReplyPrepared $prepared): void
    {
        foreach ($this->starts->get($prepared->origin, $prepared->hookId) as $start) {
            if ($start->isAfterCompaction) {
                $this->write($start, MarkRegistry::COMPACT, new MarkContent());
            }

            $this->write($start, MarkRegistry::START, new MarkContent('', $start->snapshot()));
        }
    }

    /**
     * Writes the chat's own line of the start's run.
     */
    private function write(PreparedStart $start, string $key, MarkContent $content): void
    {
        $source = new MarkSource($start->origin, self::class, $key, MarkStep::Lifecycle, $start->hookId);

        foreach ($this->marks->commandOf($source, $key, $content) as $command) {
            $this->commands->dispatch($command);
        }
    }
}
