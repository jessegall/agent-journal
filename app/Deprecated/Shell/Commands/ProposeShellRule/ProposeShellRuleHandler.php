<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ProposeShellRule;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Shell\RuleProposalResolver;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\Commands\OpenRuleProposal\OpenRuleProposalCommand;
use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\Exceptions\RequestTransitionRefused;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Shell\ProposalValidator;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;

/**
 * Opens the proposal and its first revision in the request's project, and moves the request on once the proposal is
 * complete. A command already known as a test, check or build keeps its contract: it cannot be relabelled to skip its
 * reader.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ProposeShellRuleHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ShellRequestResolver $request,

        // ----------[ Dependencies ]----------

        private ProposalValidator $validations,

    ) {}

    /**
     * @return Generator<int, OpenRuleProposalCommand, mixed, ProposalReceipt>
     *
     * @throws RuleProposalRefused
     * @throws RequestTransitionRefused
     */
    public function handle(ProposeShellRuleCommand $command): Generator
    {
        $proposed = $command->proposed;

        $request = $this->request->byId($command->shellRequestId)->resolve();

        $needsReader = $request->pause_reason->needsReader();

        $this->validations->assertCanBeProposed($proposed->rule, $needsReader);

        $open = new OpenRuleProposalCommand(
            $request->project_id,
            author: $command->actor(),
            proposed: $proposed,
            requestId: $command->requestId,
            shellRequestId: $request->id,
        );

        $opened = yield from $this->childResult($open);

        $proposal = RuleProposalResolver::one($opened->id)->resolve();

        return ProposalReceipt::of($proposal, $proposed);
    }
}
