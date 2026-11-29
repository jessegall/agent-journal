<?php

declare(strict_types=1);

namespace App\Assignments\Commands\AssignRecordForCleanup;

use App\Assignments\Contracts\CleanupAssignmentWriter;
use App\Bus\Contracts\CommandHandler;
use App\Support\AssignmentResult;

final readonly class AssignRecordForCleanupHandler implements CommandHandler
{
    public function __construct(private CleanupAssignmentWriter $writer) {}

    public function handle(AssignRecordForCleanupCommand $command): AssignmentResult
    {
        return $this->writer->assignForCleanup($command->record, $command->recipient);
    }
}
