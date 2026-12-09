<?php

declare(strict_types=1);

namespace App\Shell\Commands\ImportRuleProposals;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Commands\OpenRuleProposal\OpenRuleProposalCommand;
use App\Shell\Data\ImportedProposalReceipt;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Declarations\RuleDeclarationReader;
use App\Shell\Dtos\DeclaredProposal;
use App\Shell\Exceptions\DeclarationInvalid;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\ProposalValidator;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\SelectedProjectScope;
use Generator;

/**
 * Reads every declaration of the file first and stores nothing when one is refused; then opens one proposal per
 * declaration in the folder's project, authored by the importing actor.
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

        #[Scoped(new SelectedProjectScope())]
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
        $project = $this->project->resolve();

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
