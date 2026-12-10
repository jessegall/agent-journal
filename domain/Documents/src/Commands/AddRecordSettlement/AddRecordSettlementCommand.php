<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\AddRecordSettlement;

use App\Support\Data\RecordIdentity;
use Domain\Documents\DocumentCommand;

/**
 * Keeps who settled a document or a report, why and at which revision. Only settling a document and closing a
 * report run it, once the record took the settlement.
 *
 * @extends DocumentCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class AddRecordSettlementCommand extends DocumentCommand
{
    public function __construct(
        public string $parentId,
        public string $parentType,
        public string $reason,
        public int|null $revisionNumber = null,
    ) {}
}
