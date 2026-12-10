<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\EditRuleDeclarationRequest;
use App\Http\Resolvers\SentRuleDeclarationResolver;
use App\Http\Responses\Processes\ReviewResponder;
use App\Projects\Contracts\CurrentProject;
use App\Shell\Commands\SaveShellRule\SaveShellRuleCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class SaveShellRulePageController
{
    #[DispatchesCommand(SaveShellRuleCommand::class)]
    public function __invoke(
        EditRuleDeclarationRequest $form,
        SentRuleDeclarationResolver $sent,
        ReviewResponder $review,
        CurrentProject $projects,
    ): RedirectResponse {
        $declaration = $sent->resolve();
        $revision = $form->expectedRevision();
        $reason = $form->reason();

        return $review->run(new SaveShellRuleCommand(
            $declaration->requestId,
            $declaration->proposed,
            $revision,
            $reason,
            $projects->selection()->key(),
        ));
    }
}
