<?php

declare(strict_types=1);

namespace App\Shell\Commands\AnswerShellRequest;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Lock;

/**
 * Moves the request on with the proposal's latest revision.
 *
 * @deprecated
 */
final readonly class AnswerShellRequestHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     * @param  RuleProposalResolver<RuleProposal>  $proposal
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ShellRequestResolver $request,

        private RuleProposalResolver $proposal,

    ) {}

    public function handle(AnswerShellRequestCommand $command): void
    {
        $request = $this->request->byId($command->shellRequestId)->resolve();

        $request->replyWith($this->proposal->byId($command->ruleProposalId)->resolve());
    }
}
