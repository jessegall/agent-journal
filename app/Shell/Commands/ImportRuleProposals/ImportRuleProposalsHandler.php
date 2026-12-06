<?php

declare(strict_types=1);

namespace App\Shell\Commands\ImportRuleProposals;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\Project;
use App\Projects\SelectedProject;
use App\Shell\Data\ImportedProposalReceipt;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Declarations\RuleDeclarationReader;
use App\Shell\Dtos\DeclaredProposal;
use App\Shell\Exceptions\DeclarationInvalid;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\ProposalCheck;
use App\Shell\ShellRuleProposalService;

/**
 * Reads every declaration of the file first and stores nothing when one is refused; then opens one proposal per
 * declaration in the folder's project, authored by the importing actor.
 */
final readonly class ImportRuleProposalsHandler implements CommandHandler
{
    public function __construct(
        private RuleDeclarationReader $declarations,
        private ProposalCheck $checks,
        private SelectedProject $projects,
        private ShellRuleProposalService $proposals,
    ) {}

    /**
     * @throws DeclarationInvalid
     * @throws RuleProposalRefused
     */
    public function handle(ImportRuleProposalsCommand $command): ImportedProposalReceipt
    {
        $actor = $command->dispatchedBy();
        $project = $this->projects->find();
        $declared = $this->declarations->read($command->declarations);

        foreach ($declared as $declaration) {
            $this->checks->assertCanBeProposed($declaration->proposed->rule, false);
        }

        $receipts = array_map(
            fn (DeclaredProposal $declaration) => $this->receiptOf($project, $actor, $declaration),
            $declared,
        );

        return new ImportedProposalReceipt($receipts);
    }

    private function receiptOf(Project $project, ActorReference $actor, DeclaredProposal $declaration): ProposalReceipt
    {
        $proposal = $this->proposals->open($project, $actor, $declaration->requestId, $declaration->proposed, null);

        return ProposalReceipt::of($proposal, $declaration->proposed);
    }
}
