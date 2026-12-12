<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupHeaderData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in page in the setup frame: the form's starting values, the frame's configuration and every text it shows.
 */
#[TypeScript]
final class LoginPage extends PageObject
{
    #[DataResolver(LoginFormDataResolver::class)]
    public ClosureLazy|LoginFormData $form;

    #[DataResolver(LoginHeaderDataResolver::class)]
    public ClosureLazy|SetupHeaderData $header;

    #[DataResolver(LoginLayoutDataResolver::class)]
    public ClosureLazy|SetupStepLayoutData $layout;

    public string $emailLabel = 'Email';

    public string $passwordLabel = 'Password';

    public string $rememberLabel = 'Keep me signed in';

    public string $signingInLabel = 'Signing in';

    public string $wrongNote = "That email and password don't match. Please try again.";

    public string $throttledNote = 'Too many tries. Please wait a minute and try again.';

    /**
     * The sign-in page under the app's pages.
     */
    #[Override]
    public function component(): string
    {
        return 'login/Index';
    }
}
