<?php

declare(strict_types=1);

namespace App\Shell\Commands\ProposeShellRule;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Commands\OpenRuleProposal\OpenRuleProposalCommand;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Exceptions\RequestTransitionRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\ShellRequest;
use App\Shell\ProposalValidator;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Opens the proposal and its first revision in the request's project, and moves the request on once the proposal is
 * complete. A command already known as a test, check or build keeps its contract: it cannot be relabelled to skip its
 * reader.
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

        #[Bind('shellRequestId'), Lock]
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

        $request = $this->request->resolve();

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
