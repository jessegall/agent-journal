<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Dto\PreparedStart;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;

/**
 * Writes the mark of a prepared session start in the chat of its run.
 */
final readonly class SessionMarkWriter
{
    public function __construct(private CommandBus $commands, private ToolMarkReader $marks) {}

    /**
     * Writes the mark with the key and what it holds, for the listener that writes it.
     *
     * @param  PreparedStart  $start
     * @param  class-string  $writer
     * @param  string  $key
     * @param  MarkContent  $content
     */
    public function write(PreparedStart $start, string $writer, string $key, MarkContent $content): void
    {
        $source = new MarkSource($start->origin, $writer, $key, MarkStep::Lifecycle, $start->hookId);

        foreach ($this->marks->commandOf($source, $key, $content) as $command) {
            $this->commands->dispatch($command);
        }
    }
}
