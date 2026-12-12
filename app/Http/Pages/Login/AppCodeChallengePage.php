<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in step of a user with two-step sign-in on: the code the authenticator app shows.
 */
#[TypeScript]
final class AppCodeChallengePage extends SetupStepPageLayout
{
    public string $codeLabel = 'Code';

    public string $switchLabel = 'Use a backup code';

    public string $checkingLabel = 'Checking the code';

    /**
     * The field the code is sent in.
     */
    public string $codeField = 'code';

    /**
     * Where the code is sent.
     */
    #[Computed]
    public string $confirmHref {
        get => route('login.code.store');
    }

    /**
     * Where the other way of giving a code is.
     */
    #[Computed]
    public string $switchHref {
        get => route('login.backup-code');
    }

    /**
     * The challenge under the app's sign-in pages.
     */
    #[Override]
    public function component(): string
    {
        return 'login/CodeChallenge';
    }

    #[Override]
    protected function headerTitle(): string
    {
        return 'Your journal';
    }

    #[Override]
    protected function title(): string
    {
        return 'Enter your code';
    }

    #[Override]
    protected function line(): string
    {
        return 'Open the authenticator app on your phone.';
    }

    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Sign in']));
    }
}
