<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ImportRuleProposals;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Resolvers\Shell\RuleProposalResolver;
use App\Deprecated\Shell\Commands\OpenRuleProposal\OpenRuleProposalCommand;
use App\Deprecated\Shell\Data\ImportedProposalReceipt;
use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\Declarations\RuleDeclarationReader;
use App\Deprecated\Shell\Dtos\DeclaredProposal;
use App\Deprecated\Shell\Exceptions\DeclarationInvalid;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\ProposalValidator;
use App\Deprecated\Support\Data\RecordIdentity;
use Generator;
use App\Deprecated\Shell\Commands\ImportRuleProposals\ImportRuleProposalsCommand;

/**
 * Reads every declaration of the file first and stores nothing when one is refused; then opens one proposal per
 * declaration in the folder's project, authored by the importing actor.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ImportRuleProposalsHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ProjectResolver $project,

        // ----------[ Dependencies ]----------

        private RuleDeclarationReader $declarations,
        private ProposalValidator $validations,

    ) {}

    /**
     * @return Generator<int, OpenRuleProposalCommand, mixed, ImportedProposalReceipt>
     *
     * @throws DeclarationInvalid
     * @throws RuleProposalRefused
     */
    public function handle(ImportRuleProposalsCommand $command): Generator
    {
        $project = $this->project->selectedBy($command->projectSelectionKey)->resolve();

        $declared = $this->declarations->read($command->declarations);

        $this->assertAllCanBeProposed($declared);

        $receipts = [];

        foreach ($declared as $declaration) {
            $open = $this->openCommandFor($command, $project, $declaration);

            $opened = yield from $this->childResult($open);

            $receipts[] = $this->receiptOf($opened, $declaration);
        }

        return new ImportedProposalReceipt($receipts);
    }

    /**
     * @param  list<DeclaredProposal>  $declared
     *
     * @throws RuleProposalRefused
     */
    private function assertAllCanBeProposed(array $declared): void
    {
        foreach ($declared as $declaration) {
            $this->validations->assertCanBeProposed($declaration->proposed->rule, false);
        }
    }

    private function openCommandFor(
        ImportRuleProposalsCommand $command,
        Project $project,
        DeclaredProposal $declaration,
    ): OpenRuleProposalCommand {
        return new OpenRuleProposalCommand(
            $project->id,
            author: $command->actor(),
            proposed: $declaration->proposed,
            requestId: $declaration->requestId,
        );
    }

    private function receiptOf(RecordIdentity $opened, DeclaredProposal $declaration): ProposalReceipt
    {
        $proposal = RuleProposalResolver::one($opened->id)->resolve();

        return ProposalReceipt::of($proposal, $declaration->proposed);
    }
}
