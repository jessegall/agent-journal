<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Dialogs;

use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Drivers\Accounts\Events\AccountLoginEvent;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\DialogObject;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Data\ConnectedAccountData;
use Domain\Core\Agents\Http\Resolvers\AccountLoginsResolver;
use Domain\Core\Agents\Http\Resolvers\AddAccountDialogDataResolver;
use Domain\Core\Agents\Http\Resolvers\ConnectedAccountsResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Signing in to a new account, or to one again.
 */
#[TypeScript]
#[DialogComponent('components/account/AddAccountDialog')]
final class AddAccountDialog extends DialogObject
{
    /**
     * The ways to sign in.
     */
    #[DataResolver(AddAccountDialogDataResolver::class)]
    public ClosureLazy|AddAccountDialogData $form;

    /**
     * The sign-in this tab started; none before it started one.
     *
     * @var list<AccountLoginResource>
     */
    #[DataCollectionOf(AccountLoginResource::class)]
    #[DataResolver(AccountLoginsResolver::class, reloadSignals: [AccountLoginEvent::class])]
    public LiveProp|array $logins;

    /**
     * The account that sign-in connected, which the user can name; none before.
     *
     * @var list<ConnectedAccountData>
     */
    #[DataCollectionOf(ConnectedAccountData::class)]
    #[DataResolver(ConnectedAccountsResolver::class, reloadSignals: [AccountLoginEvent::class, AccountEvent::class])]
    public LiveProp|array $connectedAccounts;
}
