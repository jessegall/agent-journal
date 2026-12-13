<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Http\Pages\Setups\Data\FirstAccountDraftData;
use App\Http\Requests\Setup\SaveSetupNameRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class SaveSetupNameController
{
    public function __construct(private Redirector $redirect) {}

    /**
     * Keeps the name in the setup's draft and goes on to the email step.
     */
    public function __invoke(SaveSetupNameRequest $request): RedirectResponse
    {
        $session = $request->session();
        $draft = FirstAccountDraftData::fromSession($session)->withName($request->firstName(), $request->lastName());

        $draft->keepIn($session);

        return $this->redirect->route('setup.email');
    }
}
