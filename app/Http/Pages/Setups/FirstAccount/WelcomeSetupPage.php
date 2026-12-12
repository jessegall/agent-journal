<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\FirstAccount;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The greeting of a journal without an account, which starts the first account's setup.
 */
#[TypeScript]
final class WelcomeSetupPage extends SetupStepPageLayout
{
    /**
     * Where Get started goes: the name step.
     */
    #[Computed]
    public string $nextHref {
        get => route('setup.name');
    }

    /**
     * The step under the app's setup pages.
     */
    public function component(): string
    {
        return 'setups/Welcome';
    }

    protected function title(): string
    {
        return 'Welcome to your journal';
    }

    protected function line(): string
    {
        return "Let's set up your account.";
    }

    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Get started']));
    }

    protected function isCentred(): bool
    {
        return true;
    }
}
