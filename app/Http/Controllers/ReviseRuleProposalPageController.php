<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\EditRuleDeclarationRequest;
use App\Http\Resolvers\SentRuleDeclarationResolver;
use App\Http\Responses\Processes\ReviewResponder;
use App\Shell\Commands\ReviseRuleProposal\ReviseRuleProposalCommand;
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
