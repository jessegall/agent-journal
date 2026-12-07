<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\AddRecordSettlement;

use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\RecordSettlement;

/**
 * Writes the settlement beside the record that took it, for its history.
 */
final readonly class AddRecordSettlementHandler extends DocumentCommandHandler
{
    public function handle(AddRecordSettlementCommand $command): RecordSettlement
    {
        return RecordSettlement::create(
            $command->parentType,
            $command->parentId,
            $command->actor(),
            $command->reason,
            $command->revisionNumber,
        );
    }
}
