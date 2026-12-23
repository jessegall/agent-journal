<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Attributes\DataResolver;
use App\Http\Middleware\SendToSetupWithoutUser;
use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupHeaderData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use App\Http\Requests\LoginPageRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in page in the setup frame: the form's starting values, the frame's configuration and every text it shows.
 */
#[TypeScript]
#[Route('/login', 'login', ['guest', SendToSetupWithoutUser::class])]
#[PageRequest(LoginPageRequest::class)]
final class LoginPage extends PageObject implements Screen
{
    #[DataResolver(LoginFormDataResolver::class)]
    public ClosureLazy|LoginFormData $form;

    #[DataResolver(LoginHeaderDataResolver::class)]
    public ClosureLazy|SetupHeaderData $header;

    #[DataResolver(LoginLayoutDataResolver::class)]
    public ClosureLazy|SetupStepLayoutData $layout;

    #[Computed]
    public ClosureLazy|string $emailLabel {
        get => Lazy::closure(fn (): string => __('core.pages.login.email_label'));
    }

    #[Computed]
    public ClosureLazy|string $passwordLabel {
        get => Lazy::closure(fn (): string => __('core.pages.login.password_label'));
    }

    #[Computed]
    public ClosureLazy|string $rememberLabel {
        get => Lazy::closure(fn (): string => __('core.pages.login.remember_label'));
    }

    #[Computed]
    public ClosureLazy|string $signingInLabel {
        get => Lazy::closure(fn (): string => __('core.pages.login.signing_in_label'));
    }

    #[Computed]
    public ClosureLazy|string $wrongNote {
        get => Lazy::closure(fn (): string => __('core.pages.login.wrong_note'));
    }

    #[Computed]
    public ClosureLazy|string $throttledNote {
        get => Lazy::closure(fn (): string => __('core.pages.login.throttled_note'));
    }

    /**
     * The sign-in page under the app's pages.
     */
    #[Override]
    public function component(): string
    {
        return 'login/Index';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.pages.login.title');
    }
}
