<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\Contracts\PreparedStartRegistry;
use App\Engine\Sessions\Dto\PreparedStart;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\MarkRegistry;

/**
 * Marks a compaction before an allowed session start in the chat of its run, as a line of its own.
 */
final readonly class MarkSessionCompaction implements DisplayOnly
{
    public function __construct(
        private PreparedStartRegistry $starts,
        private CommandBus $commands,
        private MarkRegistry $marks,
    ) {}

    /**
     * Writes the compaction line when the start follows one.
     */
    public function handle(SessionReplyPrepared $prepared): void
    {
        $starts = $this->starts->get($prepared->origin, $prepared->hookId)->filter(self::followsCompaction(...));

        foreach ($starts as $start) {
            $source = new MarkSource(
                $start->origin,
                self::class,
                MarkRegistry::COMPACT,
                MarkStep::Lifecycle,
                $start->hookId,
            );

            foreach ($this->marks->commandOf($source, MarkRegistry::COMPACT, new MarkContent()) as $command) {
                $this->commands->dispatch($command);
            }
        }
    }

    /**
     * Whether the start follows a compaction.
     */
    private static function followsCompaction(PreparedStart $start): bool
    {
        return $start->isAfterCompaction;
    }
}
