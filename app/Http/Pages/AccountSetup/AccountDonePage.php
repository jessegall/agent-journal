<?php

declare(strict_types=1);

namespace App\Http\Pages\AccountSetup;

use App\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Http\Pages\AccountSetup\Resolvers\SignedInAccountResolver;
use App\Http\Pages\Setups\Data\SetupActionData;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The account is made and signed in: a greeting by the first name, and the way on to connecting a project.
 */
#[TypeScript]
final class AccountDonePage extends AccountSetupPageLayout
{
    public const string COMPONENT = 'account/Done';

    public function __construct(
        #[Hidden, FromContainer(SignedInAccountResolver::class)]
        public readonly SignedInAccountResolver $account,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return "You're all set, {$this->account->resolve()->firstName()}";
    }

    protected function line(): string
    {
        return 'Next, connect a project to start working.';
    }

    protected function primary(): SetupActionData
    {
        return new SetupActionData('Connect a project');
    }

    protected function isCentred(): bool
    {
        return true;
    }
}
