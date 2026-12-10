<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ApproveSampleRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Shell\Commands\ApproveSample\ApproveSampleCommand;
use Illuminate\Http\RedirectResponse;

/**
 * The owner approves one evidence sample of the request shown.
 *
 * @deprecated
 */
final readonly class ApproveSamplePageController
{
    #[DispatchesCommand(ApproveSampleCommand::class)]
    public function __invoke(ApproveSampleRequest $form, string $request, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new ApproveSampleCommand(
            $request,
            $form->expectedRevision(),
            $form->commandDigest(),
        ));
    }
}
