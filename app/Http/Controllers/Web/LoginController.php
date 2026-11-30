<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Accounts\LoginPrefill;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The sign-in page: its title and the form's starting values; the page lays them out itself.
 */
final readonly class LoginController
{
    public const string PAGE = 'login/Index';

    public function __construct(private ResponseFactory $inertia, private LoginPrefill $prefill) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, [
            'title' => 'Sign in',
            'form' => fn () => $this->prefill->current(),
        ]);
    }
}
