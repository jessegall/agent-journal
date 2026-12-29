<?php

declare(strict_types=1);

namespace Domain\Tags\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Events\RecordTypesDeleted;
use Domain\Tags\Commands\UntagTypes\UntagTypesCommand;

/**
 * Takes the tags off records of types that are gone for good.
 */
final readonly class UntagDeletedTypes
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Removes them.
     */
    public function handle(RecordTypesDeleted $event): void
    {
        $this->commands->dispatch(new UntagTypesCommand($event->types));
    }
}
