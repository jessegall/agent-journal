<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveProvenReader;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ReaderRevision;
use App\Resolvers\Processes\ReaderRevisionResolver;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Models\RuleProposal;
use App\Shell\RuleProposalApprover;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped([RuleProposal::class, ReaderRevision::class], new PredicateScope('ofShellRequest', new Bind('requestId')))]

/**
 * Approves the request's proposal once its reader and the proof of that reader belong to the request.
 */
final readonly class ApproveProvenReaderHandler implements CommandHandler
{
    /**
     * @param  RuleProposalResolver<RuleProposal>  $proposal
     * @param  ReaderRevisionResolver<ReaderRevision>  $revision
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private RuleProposalResolver $proposal,

        #[Bind('readerId')]
        private ReaderRevisionResolver $revision,

        // ----------[ Dependencies ]----------

        private RuleProposalApprover $approvals,

    ) {}

    public function handle(ApproveProvenReaderCommand $command): ApprovalReceipt
    {
        $revision = $this->revision->resolve();

        $revision->getReaderProof($command->proofId);

        return $this->approvals->approve($this->proposal->resolve(), $command->approval, $command->actor());
    }
}
