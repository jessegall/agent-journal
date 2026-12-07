<?php

declare(strict_types=1);

namespace App\Shell\Commands\InstallShippedReader;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\ActiveRuleSet;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Commands\ProposeReader\ProposeReaderCommand;
use App\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Shell\Commands\RecordShippedSample\RecordShippedSampleCommand;
use App\Shell\Data\ReaderApproval;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Exceptions\ShippedReaderUnmatched;
use App\Shell\ShellRuleRegistry;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

/**
 * Opens the reader's request, proposes the core rule with the shipped contract, records each sample that proves a
 * branch, proposes and proves the reader, then approves the rule unless the proof already did; all or nothing.
 */
#[Atomic]
final readonly class InstallShippedReaderHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private RuleProposalResolver $proposal,

        // ----------[ Dependencies ]----------

        private ActiveRuleSet $rules,
        private ShellRuleRegistry $coreRules,

    ) {}

    /**
     * @return Generator<int, OpenShellRequestCommand|ProposeShellRuleCommand|RecordShippedSampleCommand|ProposeReaderCommand|ProveReaderCommand|ApproveRuleProposalCommand, mixed, bool>
     *
     * @throws ShippedReaderUnmatched
     */
    public function handle(InstallShippedReaderCommand $command): Generator
    {
        $reader = $command->reader;

        $core = $reader->coreRuleIn($this->coreRules);

        if ($this->rules->approvedFor($core->operation()) !== []) {
            return false;
        }

        return yield from $this->installForRule($command, $core);
    }

    /** @return Generator<int, OpenShellRequestCommand|ProposeShellRuleCommand|RecordShippedSampleCommand|ProposeReaderCommand|ProveReaderCommand|ApproveRuleProposalCommand, mixed, bool> */
    private function installForRule(InstallShippedReaderCommand $command, ShellRule $core): Generator
    {
        $reader = $command->reader;
        $bindingDigest = hash('sha256', $reader->invocation);

        $request = yield from Child::result(new OpenShellRequestCommand(
            operation: $reader->invocation,
            bindingDigest: $bindingDigest,
            line: $reader->invocation,
            workingFolder: $command->folder,
            reason: RequestPauseReason::ReaderRequired,
        ));

        $requestId = $request->id;
        $draftKey = "shipped-{$reader->tool}-{$reader->version}";

        yield new ProposeShellRuleCommand($requestId, $draftKey, $reader->proposalReplacing($core));

        $runs = [];

        foreach ($reader->samples() as $sample) {
            if ($sample->provesABranch()) {
                $run = yield from Child::result(new RecordShippedSampleCommand($requestId, $reader, $sample));

                $runs[] = $run->id;
            }
        }

        $revision = yield from Child::result(
            new ProposeReaderCommand($requestId, declarationRevision: 1, definition: $reader->reader),
        );
        $proof = yield from Child::result(new ProveReaderCommand($requestId, $revision->id, $runs));

        $proposal = $this->proposal->forShellRequest($requestId)->one()->resolve();

        if ($proposal->status !== ProposalStatus::Approved) {
            $approvedReader = ReaderApproval::from(['reader_revision_id' => $revision->id, 'proof_id' => $proof->id]);
            $approval = new OwnerApproval(1, 0, [$approvedReader], 'Core ships this reader.');

            yield new ApproveRuleProposalCommand($proposal->id, $approval);
        }

        return true;
    }
}
