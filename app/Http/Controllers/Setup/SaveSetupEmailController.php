<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Http\Pages\Setups\Data\FirstAccountDraftData;
use App\Http\Requests\Setup\SaveSetupEmailRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class SaveSetupEmailController
{
    public function __construct(private Redirector $redirect) {}

    /**
     * Keeps the email in the setup's draft and goes on to the password step.
     */
    public function __invoke(SaveSetupEmailRequest $request): RedirectResponse
    {
        $session = $request->session();
        $draft = FirstAccountDraftData::fromSession($session)->withEmail($request->email());

        $draft->keepIn($session);

        return $this->redirect->route('setup.password');
    }
}
