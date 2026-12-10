<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Requests\Processes\RevokeShellPermissionsRequest;
use App\Http\Responses\Processes\ReviewResponder;
use App\Shell\Commands\RevokeShellPermissions\RevokeShellPermissionsCommand;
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
