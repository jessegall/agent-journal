<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\ApproveSampleRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Shell\Commands\ApproveSample\ApproveSampleCommand;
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
