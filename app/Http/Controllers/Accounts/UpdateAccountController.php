<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounts;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Data\UpdateAccountData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Actions\Contracts\PageCommandDispatcher;
use App\Http\Actions\PageCommandInput;
use App\Http\Requests\UpdateAccountRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Changes an account the viewer manages and goes back to the page.
 */
#[Policy(Account::class, Authorize::Update)]
final readonly class UpdateAccountController
{
    public function __construct(private PageCommandDispatcher $commands) {}

    /**
     * Changes the account by the values of the form.
     */
    public function __invoke(UpdateAccountRequest $request, PageCommandInput $input, Account $target): RedirectResponse
    {
        $data = $input->dataOf(UpdateAccountData::class);

        return $this->commands->dispatchAndGoBack(new UpdateAccountCommand($target->id, $data));
    }
}
