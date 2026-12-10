<?php

declare(strict_types=1);

namespace App\Shell\Commands\ReviseRuleProposal;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Shell\Commands\AddRuleProposalRevision\AddRuleProposalRevisionCommand;
use App\Shell\Commands\AnswerShellRequest\AnswerShellRequestCommand;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use App\Shell\ProposalValidator;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Adds the author's next revision; the request the proposal answers starts collecting again from it.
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

        #[Bind, Lock, Load('shellRequest')]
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

        $proposal = $this->proposal->resolve();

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
