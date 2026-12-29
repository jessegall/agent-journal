<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Events\RecordTypesDeleted;
use Domain\Comments\Commands\DeleteCommentsOfTypes\DeleteCommentsOfTypesCommand;

/**
 * Deletes the comments on records of types that are gone for good.
 */
final readonly class DeleteCommentsOfDeletedTypes
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Deletes them.
     */
    public function handle(RecordTypesDeleted $event): void
    {
        $this->commands->dispatch(new DeleteCommentsOfTypesCommand($event->types));
    }
}
