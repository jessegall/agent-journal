<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\AnswerShellRequest;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Shell\RuleProposalResolver;
use App\Deprecated\Resolvers\Shell\ShellRequestResolver;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Shell\Commands\AnswerShellRequest\AnswerShellRequestCommand;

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
