<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use App\Engine\Sessions\PreparedStartRegistry;
use App\Http\Pages\Enums\MarkStep;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Support\MarkRegistry;

/**
 * Marks each allowed session start in the chat of its run, with the exact reply it was sent.
 */
final readonly class MarkSessionStart implements DisplayOnly
{
    public function __construct(
        private PreparedStartRegistry $starts,
        private CommandBus $commands,
        private MarkRegistry $marks,
    ) {}

    /**
     * Writes the start, even for an empty reply.
     */
    public function handle(SessionReplyPrepared $prepared): void
    {
        foreach ($this->starts->get($prepared->origin, $prepared->hookId) as $start) {
            $source = new MarkSource(
                $start->origin,
                self::class,
                MarkRegistry::START,
                MarkStep::Lifecycle,
                $start->hookId,
            );

            $content = new MarkContent(payload: $start->snapshot());

            foreach ($this->marks->commandOf($source, MarkRegistry::START, $content) as $command) {
                $this->commands->dispatch($command);
            }
        }
    }
}
