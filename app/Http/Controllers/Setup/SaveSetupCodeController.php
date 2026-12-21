<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Http\Requests\Setup\SaveSetupCodeRequest;
use App\Http\Support\SetupCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;

final readonly class SaveSetupCodeController
{
    public function __construct(
        private SetupCode $setupCode,
        private Redirector $redirect,
    ) {}

    /**
     * Keeps the right code in the browser and goes on to the setup.
     */
    public function __invoke(SaveSetupCodeRequest $request): RedirectResponse
    {
        $code = $request->code();

        if (! $this->setupCode->isRight($code)) {
            throw ValidationException::withMessages(['code' => __('core.requests.setup.save_code.wrong')]);
        }

        return $this->redirect->route('setup')->withCookie($this->setupCode->cookieWith($code));
    }
}
