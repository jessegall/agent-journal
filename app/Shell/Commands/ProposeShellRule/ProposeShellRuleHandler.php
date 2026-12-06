<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProposeShellRule;

use App\Bus\Contracts\CommandHandler;
use App\Processes\ProcessAdministration;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\ProposalChecks;
use App\Shell\ShellRuleProposalService;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Opens the proposal and its first revision in the request's project, and moves the request on once the proposal is
 * complete. A command already known as a test, check or build keeps its contract: it cannot be relabelled to skip its
 * reader.
 */
final readonly class ProposeShellRuleHandler implements CommandHandler
{
    public function __construct(
        private ProcessAdministration $administration,
        private ProposalChecks $checks,
        private ShellRuleProposalService $proposals,
        #[Resolver(lock: true)]
        private ShellRequestResolver $shellRequestResolver,
    ) {}

    /**
     * @throws RuleProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ProposeShellRuleCommand $command): ProposalReceipt
    {
        $actor = $command->dispatchedBy();
        $request = $this->shellRequestResolver->withIdAndProject($command->shellRequestId)->one()->resolve();

        if (! $request->acceptsProposalFrom($actor, $this->administration->isGrantedToCaller())) {
            throw RuleProposalRefused::notTheRequester($request->id);
        }

        $this->checks->assertCanBeProposed($command->proposed->rule, $request->pause_reason->needsReader());

        $proposal = $this->proposals->open(
            $request->project,
            $actor,
            $command->requestId,
            $command->proposed,
            $request,
        );

        if ($proposal->wasRecentlyCreated) {
            $request->replyWith($proposal);
        }

        return ProposalReceipt::of($proposal, $command->proposed);
    }
}
