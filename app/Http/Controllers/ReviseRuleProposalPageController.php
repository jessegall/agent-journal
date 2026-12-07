<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\EditRuleDeclarationRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Shell\Commands\ReviseRuleProposal\ReviseRuleProposalCommand;
use App\Shell\Declarations\RuleDeclarationReader;
use Illuminate\Http\RedirectResponse;

final readonly class ReviseRuleProposalPageController
{
    #[DispatchesCommand(ReviseRuleProposalCommand::class)]
    public function __invoke(
        EditRuleDeclarationRequest $form,
        string $proposal,
        RuleDeclarationReader $declarations,
        ReviewResponder $review,
    ): RedirectResponse {
        $declaration = $declarations->readSentFile($form->declaration());
        $revision = $form->expectedRevision();

        return $review->run(new ReviseRuleProposalCommand(
            $proposal,
            $declaration->proposed,
            $revision,
        ));
    }
}
