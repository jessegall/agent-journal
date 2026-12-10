<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Setup;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Data\AccountDraftData;
use App\Deprecated\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Deprecated\Http\Pages\Accounts\Setup\Resolvers\AccountDraftDataResolver;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The account's first step: the user's first and last name, filled with what this browser gave before.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountNamePage extends AccountSetupPageLayout
{
    public const string COMPONENT = 'account/Name';

    public string $firstNameLabel;

    public string $lastNameLabel;

    public function __construct(
        #[DataResolver(AccountDraftDataResolver::class)]
        public readonly ClosureLazy|AccountDraftData $draft,
    ) {
        $this->firstNameLabel = 'First name';
        $this->lastNameLabel = 'Last name';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Hi, who are you?';
    }

    protected function line(): string
    {
        return 'What should we call you?';
    }

    protected function back(): SetupActionData
    {
        return new SetupActionData('Back');
    }

    protected function primary(): SetupActionData
    {
        return new SetupActionData('Continue');
    }

    protected function stage(): int
    {
        return 1;
    }
}
