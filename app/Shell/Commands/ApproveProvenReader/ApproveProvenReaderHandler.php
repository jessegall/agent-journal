<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveProvenReader;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Processes\ReaderProofResolver;
use App\Resolvers\Processes\ReaderRevisionResolver;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Models\RuleProposal;
use App\Shell\RuleProposalApprover;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Approves the request's proposal once its reader and the proof of that reader belong to the request.
 */
final readonly class ApproveProvenReaderHandler implements CommandHandler
{
    /**
     * @param  RuleProposalResolver<RuleProposal>  $proposal
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private RuleProposalResolver $proposal,

        #[Resolver]
        private ReaderRevisionResolver $revision,

        #[Resolver]
        private ReaderProofResolver $proof,

        // ----------[ Dependencies ]----------

        private RuleProposalApprover $approvals,

    ) {}

    public function handle(ApproveProvenReaderCommand $command): ApprovalReceipt
    {
        $proposal = $this->proposal->forShellRequest($command->requestId)->one()->resolve();
        $reader = $this->revision->forShellRequestWithId($command->requestId, $command->readerId)->one()->resolve();
        $this->proof->forReaderRevisionWithId($reader->id, $command->proofId)->one()->resolve();

        return $this->approvals->approve($proposal, $command->approval, $command->dispatchedBy());
    }
}
