<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\ShellRequestRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Shell\Commands\CancelShellRequest\CancelShellRequestCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class CancelShellRequestPageController
{
    #[DispatchesCommand(CancelShellRequestCommand::class)]
    public function __invoke(ShellRequestRequest $form, ReviewResponder $review): RedirectResponse
    {
        return $review->run(new CancelShellRequestCommand($form->requestId()));
    }
}
