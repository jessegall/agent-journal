<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The first-user form, while the journal has no user; once one exists, the sign-in page.
 */
final readonly class SetupPageController
{
    /**
     * Shows the first-user form, or goes to sign-in once a user exists.
     */
    public function __invoke(ResponseFactory $inertia, Redirector $redirect): Response|RedirectResponse
    {
        if (User::query()->exists()) {
            return $redirect->route('login');
        }

        return $inertia->render('setups/FirstUser', ['form' => ['name' => '', 'email' => '']]);
    }
}
