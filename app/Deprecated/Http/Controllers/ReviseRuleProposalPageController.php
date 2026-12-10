<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\EditRuleDeclarationRequest;
use App\Deprecated\Http\Resolvers\SentRuleDeclarationResolver;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Shell\Commands\ReviseRuleProposal\ReviseRuleProposalCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class ReviseRuleProposalPageController
{
    #[DispatchesCommand(ReviseRuleProposalCommand::class)]
    public function __invoke(
        EditRuleDeclarationRequest $form,
        string $proposal,
        SentRuleDeclarationResolver $sent,
        ReviewResponder $review,
    ): RedirectResponse {
        $declaration = $sent->resolve();
        $revision = $form->expectedRevision();

        return $review->run(new ReviseRuleProposalCommand(
            $proposal,
            $declaration->proposed,
            $revision,
        ));
    }
}
