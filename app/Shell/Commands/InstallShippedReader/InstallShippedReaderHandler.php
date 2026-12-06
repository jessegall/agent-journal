<?php

declare(strict_types=1);

namespace App\Shell\Commands\InstallShippedReader;

use App\Bus\Attributes\AtomicChildren;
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
#[AtomicChildren('An installed reader includes its approved proof samples.')]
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

        $requestId = (yield from Child::run(new OpenShellRequestCommand(
            $reader->invocation,
            $bindingDigest,
            $reader->invocation,
            $command->folder,
            RequestPauseReason::ReaderRequired,
        )))->get();

        $draftKey = "shipped-{$reader->tool}-{$reader->version}";

        yield new ProposeShellRuleCommand($requestId, $draftKey, $reader->proposalReplacing($core));

        $runs = [];

        foreach ($reader->samples() as $sample) {
            if ($sample->provesABranch()) {
                $runs[] = (yield from Child::run(new RecordShippedSampleCommand($requestId, $reader, $sample)))->get();
            }
        }

        $readerId = (yield from Child::run(new ProposeReaderCommand($requestId, 1, $reader->reader)))->get();
        $proofId = (yield from Child::run(new ProveReaderCommand($requestId, $readerId, $runs)))->get();

        $proposal = $this->proposal->forShellRequest($requestId)->one()->resolve();

        if ($proposal->status !== ProposalStatus::Approved) {
            $approvedReader = ReaderApproval::from(['reader_revision_id' => $readerId, 'proof_id' => $proofId]);
            $approval = new OwnerApproval(1, 0, [$approvedReader], 'Core ships this reader.');

            yield new ApproveRuleProposalCommand($proposal->id, $approval);
        }

        return true;
    }
}
