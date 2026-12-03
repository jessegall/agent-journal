<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveProvenReader;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ReaderProof;
use App\Processes\Models\ReaderRevision;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Models\RuleProposal;
use App\Shell\RuleApprovals;

/**
 * Approves the request's proposal once its reader and the proof of that reader belong to the request.
 */
final readonly class ApproveProvenReaderHandler implements CommandHandler
{
    public function __construct(private RuleApprovals $approvals) {}

    public function handle(ApproveProvenReaderCommand $command): ApprovalReceipt
    {
        $proposal = RuleProposal::query()->ofShellRequest($command->requestId)->lockForUpdate()->sole();
        $reader = ReaderRevision::query()->ofShellRequest($command->requestId)->whereKey($command->readerId)->sole();
        ReaderProof::query()->ofReaderRevision($reader->id)->whereKey($command->proofId)->sole();

        return $this->approvals->approve($proposal, $command->approval, $command->dispatchedBy());
    }
}
