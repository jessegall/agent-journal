<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first account's third stage: the password, which creates the account and signs the user in.
 */
#[TypeScript]
final class PasswordSetupPage extends SetupStepPageLayout
{
    public string $passwordLabel = 'Password';

    public string $passwordHint = 'At least 12 characters, with a capital letter, a number and a symbol.';

    public string $creatingLabel = 'Creating your account';

    /**
     * Where the password is sent to create the account.
     */
    #[Computed]
    public string $createHref {
        get => route('setup.store');
    }

    /**
     * The step under the app's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Password';
    }

    #[Override]
    protected function title(): string
    {
        return 'Choose a password';
    }

    #[Override]
    protected function line(): string
    {
        return "You'll sign in with it and your email.";
    }

    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Create account']));
    }
}
