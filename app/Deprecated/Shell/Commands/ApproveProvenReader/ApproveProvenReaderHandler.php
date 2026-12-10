<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ApproveProvenReader;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Shell\RuleProposalResolver;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Deprecated\Shell\Data\ApprovalReceipt;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Shell\Commands\ApproveProvenReader\ApproveProvenReaderCommand;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Approves the request's proposal once its reader and the proof of that reader belong to the request.
 */
final readonly class ApproveProvenReaderHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  RuleProposalResolver<RuleProposal>  $proposal
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private RuleProposalResolver $proposal,

        private ShellRequestResolver $request,

    ) {}

    /**
     * @return Generator<int, ApproveRuleProposalCommand, mixed, ApprovalReceipt>
     */
    public function handle(ApproveProvenReaderCommand $command): Generator
    {
        $revision = $this->request->byId($command->requestId)->resolve()->getReaderRevision($command->readerRevisionId);

        $proposal = $this->proposal->ofShellRequest($command->requestId)->resolve();

        $revision->getReaderProof($command->proofId);

        return yield from $this->childResult(new ApproveRuleProposalCommand($proposal->id, $command->approval));
    }
}
