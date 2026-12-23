<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounts;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Actions\Contracts\PageCommandDispatcher;
use App\Http\Requests\DeleteAccountRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Removes an account the viewer manages and goes back to the page.
 */
#[Policy(Account::class, Authorize::Delete)]
final readonly class DeleteAccountController
{
    public function __construct(private PageCommandDispatcher $commands, private PageActionResponder $responder) {}

    /**
     * Removes the account with the login the journal holds for it.
     */
    public function __invoke(DeleteAccountRequest $request, Account $target): RedirectResponse
    {
        $this->commands->dispatch(new DeleteAccountCommand($target->id));

        return $this->responder->afterDelete($target->id, $request->string('notice')->toString());
    }
}
