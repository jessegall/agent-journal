<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProposeShellRule;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\ShellRequest;
use App\Shell\ProposalCheck;
use App\Shell\ShellRuleProposalService;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Opens the proposal and its first revision in the request's project, and moves the request on once the proposal is
 * complete. A command already known as a test, check or build keeps its contract: it cannot be relabelled to skip its
 * reader.
 */
final readonly class ProposeShellRuleHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('shellRequestId'), Lock, Load('project')]
        private ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private ProposalCheck $checks,
        private ShellRuleProposalService $proposals,

    ) {}

    /**
     * @throws RuleProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ProposeShellRuleCommand $command): ProposalReceipt
    {
        $actor = $command->actor();

        $request = $this->request->resolve();

        return $this->openProposal($command, $request, $actor);
    }

    private function openProposal(
        ProposeShellRuleCommand $command,
        ShellRequest $request,
        ActorReference $actor,
    ): ProposalReceipt {
        $proposed = $command->proposed;
        $needsReader = $request->pause_reason->needsReader();
        $this->checks->assertCanBeProposed($proposed->rule, $needsReader);

        $proposal = $this->proposals->open(
            $request->project,
            $actor,
            $command->requestId,
            $proposed,
            $request,
        );

        if ($this->wasJustCreated($proposal)) {
            $request->replyWith($proposal);
        }

        return ProposalReceipt::of($proposal, $proposed);
    }

    private function wasJustCreated(RuleProposal $proposal): bool
    {
        return (bool) ($proposal->wasRecentlyCreated);
    }
}
