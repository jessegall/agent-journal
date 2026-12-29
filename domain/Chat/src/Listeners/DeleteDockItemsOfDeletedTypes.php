<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Events\RecordTypesDeleted;
use Domain\Chat\Commands\DeleteDockItemsOfTypes\DeleteDockItemsOfTypesCommand;

/**
 * Deletes the docked cards of records of types that are gone for good.
 */
final readonly class DeleteDockItemsOfDeletedTypes
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Deletes them.
     */
    public function handle(RecordTypesDeleted $event): void
    {
        $this->commands->dispatch(new DeleteDockItemsOfTypesCommand($event->types));
    }
}
