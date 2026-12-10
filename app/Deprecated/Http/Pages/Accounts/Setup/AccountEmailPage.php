<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Setup;

use App\Deprecated\Http\Data\AccountDraftData;
use App\Deprecated\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Deprecated\Http\Pages\Accounts\Setup\Resolvers\AccountDraftDataResolver;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The account's second step: the email the user signs in with, greeting them by the first name they gave.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountEmailPage extends AccountSetupPageLayout
{
    public const string COMPONENT = 'account/Email';

    public string $emailLabel;

    public string $email;

    public function __construct(
        #[Hidden, FromContainer(AccountDraftDataResolver::class)]
        public readonly AccountDraftDataResolver $drafts,
    ) {
        $this->emailLabel = 'Email';
        $this->email = $this->draft()->email;
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return "Nice to meet you, {$this->draft()->firstName}";
    }

    protected function line(): string
    {
        return "What's your email address? You'll use it to sign in.";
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
        return 2;
    }

    private function draft(): AccountDraftData
    {
        return $this->drafts->resolve();
    }
}
