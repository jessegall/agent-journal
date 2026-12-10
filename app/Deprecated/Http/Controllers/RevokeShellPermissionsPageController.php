<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Processes\RevokeShellPermissionsRequest;
use App\Deprecated\Http\Responses\Processes\ReviewResponder;
use App\Deprecated\Shell\Commands\RevokeShellPermissions\RevokeShellPermissionsCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class RevokeShellPermissionsPageController
{
    #[DispatchesCommand(RevokeShellPermissionsCommand::class)]
    public function __invoke(RevokeShellPermissionsRequest $form, ReviewResponder $review): RedirectResponse
    {
        return $review->run($form->command());
    }
}
