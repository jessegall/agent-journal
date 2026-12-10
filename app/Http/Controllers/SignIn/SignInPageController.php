<?php

declare(strict_types=1);

namespace App\Http\Controllers\SignIn;

use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The sign-in page, empty.
 */
final readonly class SignInPageController
{
    /**
     * Shows the empty sign-in form.
     */
    public function __invoke(ResponseFactory $inertia): Response
    {
        $form = [
            'email' => '',
            'password' => '',
            'shouldRemember' => false,
        ];

        return $inertia->render('login/Index', ['form' => $form]);
    }
}
