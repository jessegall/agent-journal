<?php

declare(strict_types=1);

namespace App\Shell\Commands\AnswerShellRequest;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\RuleProposalResolver;
use App\Resolvers\Shell\ShellRequestResolver;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Moves the request on with the proposal's latest revision.
 */
final readonly class AnswerShellRequestHandler implements CommandHandler
{
    /**
     * @param  ShellRequestResolver<ShellRequest>  $request
     * @param  RuleProposalResolver<RuleProposal>  $proposal
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('shellRequestId'), Lock]
        private ShellRequestResolver $request,

        #[Bind('ruleProposalId')]
        private RuleProposalResolver $proposal,

    ) {}

    public function handle(AnswerShellRequestCommand $command): void
    {
        $request = $this->request->resolve();

        $request->replyWith($this->proposal->resolve());
    }
}
