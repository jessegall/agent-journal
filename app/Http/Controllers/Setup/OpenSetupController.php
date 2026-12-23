<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Http\Requests\SetupOpenRequest;
use App\Http\Support\SetupCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class OpenSetupController
{
    public function __construct(
        private SetupCode $setupCode,
        private Redirector $redirect,
    ) {}

    /**
     * Keeps the code of the address in the browser and goes on to the setup, which says when it is the wrong one.
     */
    public function __invoke(SetupOpenRequest $request, string $code): RedirectResponse
    {
        return $this->redirect->route('setup')->withCookie($this->setupCode->cookieWith($code));
    }
}
