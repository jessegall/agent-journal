<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveProvenReader;

use App\Bus\Command;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Dtos\OwnerApproval;

/**
 * A proven reader of a command already allowed is approved by its proof, with the prover as the approver; only the
 * proof that was just recorded runs it.
 *
 * @extends Command<ApprovalReceipt>
 */
final readonly class ApproveProvenReaderCommand extends Command
{
    public function __construct(
        public string $requestId,
        public string $readerId,
        public string $proofId,
        public OwnerApproval $approval,
    ) {}
}
