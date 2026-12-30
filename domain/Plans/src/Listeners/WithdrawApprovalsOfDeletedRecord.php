<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Events\RecordDeletedEvent;
use Domain\Plans\Commands\WithdrawApprovalsOfRecord\WithdrawApprovalsOfRecordCommand;

/**
 * Takes back the yeses about a deleted record.
 */
final readonly class WithdrawApprovalsOfDeletedRecord
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Takes them back.
     */
    public function handle(RecordDeletedEvent $event): void
    {
        $this->commands->dispatch(new WithdrawApprovalsOfRecordCommand($event->deletedRecord()));
    }
}
