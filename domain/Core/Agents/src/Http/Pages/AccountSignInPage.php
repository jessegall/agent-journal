<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Engine\Drivers\Accounts\Events\AccountLoginEvent;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Domain\Core\Agents\Http\Requests\AccountSignInRequest;
use Domain\Core\Agents\Http\Resolvers\AccountLoginsResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tab the add account dialog opens for a sign-in: it waits for the provider's sign-in address and goes there, so it
 * needs no other tab in front.
 */
#[TypeScript]
#[PageRequest(AccountSignInRequest::class)]
#[Route('/accounts/sign-in', 'accounts.sign_in')]
final class AccountSignInPage extends PageObject implements Screen
{
    /**
     * The sign-in the address names, kept current until it gives its sign-in address.
     *
     * @var list<AccountLoginResource>
     */
    #[DataCollectionOf(AccountLoginResource::class)]
    #[DataResolver(AccountLoginsResolver::class, reloadSignals: [AccountLoginEvent::class])]
    public LiveProp|array $accountLogins;

    #[Computed]
    public ClosureLazy|string $openingText {
        get => Lazy::closure(fn (): string => __('agents.pages.account_sign_in.opening_text'));
    }

    #[Computed]
    public ClosureLazy|string $preparingText {
        get => Lazy::closure(fn (): string => __('agents.add_account_dialog.of_providers.preparing_text'));
    }

    #[Computed]
    public ClosureLazy|string $dockerAwayText {
        get => Lazy::closure(fn (): string => __('agents.add_account_dialog.of_providers.docker_away_text'));
    }

    #[Computed]
    public ClosureLazy|string $failedTitle {
        get => Lazy::closure(fn (): string => __('agents.pages.account_sign_in.failed_title'));
    }

    /**
     * The waiting page, without the app's frame.
     */
    #[Override]
    public function component(): string
    {
        return 'login/AccountSignIn';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('agents.pages.account_sign_in.title');
    }

    /**
     * The page opens in a window of its own, without the bars of the app.
     */
    #[Override]
    protected function showsTopBar(): bool
    {
        return false;
    }
}
