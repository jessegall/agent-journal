<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\ShellRequestRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Shell\Commands\CancelShellRequest\CancelShellRequestCommand;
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
