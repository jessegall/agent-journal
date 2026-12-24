<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounts;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Http\Actions\Contracts\PageCommandDispatcher;
use App\Http\Requests\ShareAccountRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Chooses who may use an account, for its owner alone.
 */
#[Policy(Account::class, Authorize::Update)]
final readonly class ShareAccountController
{
    public function __construct(private PageCommandDispatcher $commands) {}

    /**
     * Shares the account with the user, or with everyone when none is named, or stops sharing it.
     */
    public function __invoke(ShareAccountRequest $request, Account $target): RedirectResponse
    {
        $userId = Option::when($request->filled('user'), $request->string('user')->toString());

        return $this->commands->dispatchAndGoBack(
            new ShareAccountCommand($target->id, $request->boolean('isAllowed'), $userId),
        );
    }
}
