<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in step of a user with two-step sign-in on who has no phone at hand: one of the saved backup codes.
 */
#[TypeScript]
final class BackupCodeChallengePage extends SetupStepPageLayout
{
    public string $codeLabel = 'Backup code';

    public string $switchLabel = 'Use the app instead';

    public string $checkingLabel = 'Checking the code';

    /**
     * The field the code is sent in.
     */
    public string $codeField = 'recovery_code';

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
        get => route('login.code');
    }

    /**
     * The challenge under the app's sign-in pages.
     */
    public function component(): string
    {
        return 'login/CodeChallenge';
    }

    protected function headerTitle(): string
    {
        return 'Your journal';
    }

    protected function title(): string
    {
        return 'Enter a backup code';
    }

    protected function line(): string
    {
        return 'One of the codes you saved when you turned on two-step sign-in.';
    }

    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Sign in']));
    }
}
