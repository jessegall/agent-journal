<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\EditRuleDeclarationRequest;
use App\Deprecated\Http\Resolvers\SentRuleDeclarationResolver;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Shell\Commands\SaveShellRule\SaveShellRuleCommand;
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
