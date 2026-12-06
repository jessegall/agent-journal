<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveProvenReader;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Processes\ReaderProofResolver;
use App\Resolvers\Processes\ReaderRevisionResolver;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\RuleProposalApprover;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Approves the request's proposal once its reader and the proof of that reader belong to the request.
 */
final readonly class ApproveProvenReaderHandler implements CommandHandler
{
    public function __construct(
        private RuleProposalApprover $approvals,
        #[Locked]
        private RuleProposalResolver $ruleProposalResolver,
        #[Resolver]
        private ReaderRevisionResolver $readerRevisionResolver,
        #[Resolver]
        private ReaderProofResolver $readerProofResolver,
    ) {}

    public function handle(ApproveProvenReaderCommand $command): ApprovalReceipt
    {
        $proposal = $this->ruleProposalResolver->forShellRequest($command->requestId)->one()->resolve();
        $reader = $this->readerRevisionResolver->forShellRequestWithId($command->requestId, $command->readerId)->one()->resolve();
        $this->readerProofResolver->forReaderRevisionWithId($reader->id, $command->proofId)->one()->resolve();

        return $this->approvals->approve($proposal, $command->approval, $command->dispatchedBy());
    }
}
