<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ReviseRuleProposal;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Shell\RuleProposalResolver;
use App\Deprecated\Shell\Commands\AddRuleProposalRevision\AddRuleProposalRevisionCommand;
use App\Deprecated\Shell\Commands\AnswerShellRequest\AnswerShellRequestCommand;
use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\Exceptions\RequestTransitionRefused;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\ProposalValidator;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Shell\Commands\ReviseRuleProposal\ReviseRuleProposalCommand;

/**
 * Adds the author's next revision; the request the proposal answers starts collecting again from it.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ReviseRuleProposalHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  RuleProposalResolver<RuleProposal>  $proposal
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('shellRequest')]
        private RuleProposalResolver $proposal,

        // ----------[ Dependencies ]----------

        private ProposalValidator $validations,

    ) {}

    /**
     * @return Generator<int, AddRuleProposalRevisionCommand|AnswerShellRequestCommand, mixed, ProposalReceipt>
     *
     * @throws RuleProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ReviseRuleProposalCommand $command): Generator
    {
        $proposed = $command->proposed;

        $proposal = $this->proposal->byId($command->proposalId)->resolve();

        $request = $proposal->shellRequest;

        $this->assertCanRevise($command, $proposal);

        yield new AddRuleProposalRevisionCommand($proposal->id, $command->actor(), $proposed);

        if ($request !== null) {
            yield new AnswerShellRequestCommand($request->id, $proposal->id);
        }

        $proposal->refresh();

        return ProposalReceipt::of($proposal, $proposed);
    }

    /**
     * @throws RuleProposalRefused
     */
    private function assertCanRevise(ReviseRuleProposalCommand $command, RuleProposal $proposal): void
    {
        $request = $proposal->shellRequest;
        $needsReader = $request !== null && $request->pause_reason->needsReader();

        $this->validations->assertCanBeProposed($command->proposed->rule, $needsReader);
        $proposal->assertRevisableAt($command->expectedRevision);
    }
}
