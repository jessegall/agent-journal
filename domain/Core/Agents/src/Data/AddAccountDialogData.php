<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageDialogData;
use Domain\Core\Agents\Data\Builders\AddAccountDialogDataBuilder;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Signing in to a new account, in the add account dialog and in the setup: its texts, the providers it offers and the
 * addresses it posts to.
 */
#[Buildable]
#[TypeScript]
final class AddAccountDialogData extends JournalData
{
    use AddAccountDialogDataBuilder;

    /**
     * The name of the dialog the Add account action opens.
     */
    private const string DIALOG = 'accounts.add';

    private const string COMPONENT = 'components/addAccount/AddAccountDialog';

    /**
     * @param  list<AccountProviderChoiceData>  $providers
     */
    public function __construct(
        public readonly string $dialog,
        public readonly string $title,
        #[DataCollectionOf(AccountProviderChoiceData::class)]
        public readonly array $providers,
        public readonly string $providerLabel,
        public readonly string $methodLabel,
        public readonly string $chooseHint,
        public readonly string $nameLabel,
        public readonly string $nameHint,
        public readonly string $continueLabel,
        public readonly string $backLabel,
        public readonly string $connectLabel,
        public readonly string $connectedTitle,
        public readonly string $doneLabel,
        public readonly string $url,
        public readonly string $loginUrl,
        public readonly string $startingText,
        public readonly string $openLinkLabel,
        public readonly string $deviceCodeText,
        public readonly string $codeLabel,
        public readonly string $codeHint,
        public readonly string $sendCodeLabel,
        public readonly string $waitingText,
        public readonly string $failedTitle,
        public readonly string $tryAgainLabel,
    ) {}

    /**
     * The header's actions of a page that adds accounts: Add account, in the top right.
     */
    public static function headerActions(): PageActionSetData
    {
        $add = PageActionData::dialog('Add account', self::DIALOG);

        return PageActionSetData::withPrimary($add);
    }

    /**
     * The dialog as a page names it: what its action opens, and the component that draws it.
     */
    public static function pageDialog(): PageDialogData
    {
        $component = PageComponentData::ofPage(self::class, self::COMPONENT);

        return PageDialogData::from(['name' => self::DIALOG, 'component' => $component]);
    }

    /**
     * The dialog with every provider, each with how its login is given.
     */
    public static function ofProviders(AccountProviderRegistry $registry): self
    {
        $providers = $registry->all();
        $url = route('setup.accounts.store');

        return self::builder()
            ->dialog(self::DIALOG)
            ->title('Add an account')
            ->providers($providers)
            ->providerLabel('Provider')
            ->methodLabel('How to sign in')
            ->chooseHint('Choose a way to sign in to continue.')
            ->nameLabel('Name')
            ->nameHint('A name you will recognise, such as Work.')
            ->continueLabel('Continue')
            ->backLabel('Back')
            ->connectLabel('Connect')
            ->connectedTitle('Connected')
            ->doneLabel('Done')
            ->url($url)
            ->loginUrl(route('accounts.logins.store'))
            ->startingText('Starting the sign-in…')
            ->openLinkLabel('Open the sign-in page')
            ->deviceCodeText('Enter this code on the sign-in page:')
            ->codeLabel('Code')
            ->codeHint('Paste the code the sign-in page gives you.')
            ->sendCodeLabel('Send code')
            ->waitingText('Waiting for the sign-in to finish…')
            ->failedTitle('The sign-in failed')
            ->tryAgainLabel('Try again')
            ->build();
    }
}
