<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\RunPageRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Processes\Commands\RevokeRunOutcomeAccess\RevokeRunOutcomeAccessCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class RevokeRunOutcomeAccessPageController
{
    #[DispatchesCommand(RevokeRunOutcomeAccessCommand::class)]
    public function __invoke(RunPageRequest $form, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new RevokeRunOutcomeAccessCommand($form->runId()));
    }
}
