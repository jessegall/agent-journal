<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveProvenReader;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ReaderRevision;
use App\Resolvers\Processes\ReaderRevisionResolver;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Commands\RecordRuleApproval\RecordRuleApprovalCommand;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Models\RuleProposal;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;

// ----------[ Scopes ]----------

#[Scoped([RuleProposal::class, ReaderRevision::class], new PredicateScope('ofShellRequest', new Bind('requestId')))]

// ----------[ Attributes ]----------

#[Atomic]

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

    ) {}

    /**
     * @return Generator<int, RecordRuleApprovalCommand, mixed, ApprovalReceipt>
     */
    public function handle(ApproveProvenReaderCommand $command): Generator
    {
        $revision = $this->revision->resolve();
        $proposal = $this->proposal->resolve();

        $revision->getReaderProof($command->proofId);

        return yield from Child::result(new RecordRuleApprovalCommand($proposal->id, $command->approval));
    }
}
