<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\ToolMarkReader;

/**
 * Shows in the chat of an agent that it started a panic, and why.
 */
#[DisplayOnly]
final readonly class MarkPanic
{
    public function __construct(private CommandBus $commands, private ToolMarkReader $marks) {}

    /**
     * Writes the line of the panic the call starts; nothing for any other call.
     */
    public function handle(HookCalled $call): void
    {
        $origin = new RunOrigin($call->runId, $call->actorId, $call->subject);
        $source = new MarkSource($origin, self::class, ToolMarkReader::PANIC, MarkStep::Lifecycle, $call->hookId);

        foreach ($call->panicReason as $reason) {
            $content = new MarkContent(preview: new Some($reason));

            foreach ($this->marks->commandOf($source, ToolMarkReader::PANIC, $content) as $command) {
                $this->commands->dispatch($command);
            }
        }
    }
}
