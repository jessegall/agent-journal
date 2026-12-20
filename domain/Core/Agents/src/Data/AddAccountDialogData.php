<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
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
     * The component.
     */
    private const string COMPONENT = 'components/account/AddAccountDialog';

    /**
     * @param  DialogReferenceData  $dialog
     * @param  string  $title
     * @param  list<AccountProviderChoiceData>  $providers
     * @param  string  $providerLabel
     * @param  string  $methodLabel
     * @param  string  $chooseHint
     * @param  string  $continueLabel
     * @param  string  $backLabel
     * @param  string  $connectLabel
     * @param  string  $connectedTitle
     * @param  string  $nameLabel
     * @param  string  $doneLabel
     * @param  string  $url
     * @param  string  $loginUrl
     * @param  string  $startingText
     * @param  string  $openingText
     * @param  string  $signInStepTitle
     * @param  string  $signInStepLine
     * @param  string  $openLinkLabel
     * @param  string  $codeStepTitle
     * @param  string  $deviceCodeText
     * @param  string  $devicePageText
     * @param  string  $codeLabel
     * @param  string  $codeHint
     * @param  string  $sendCodeLabel
     * @param  string  $waitingText
     * @param  string  $connectingText
     * @param  string  $failedTitle
     * @param  string  $tryAgainLabel
     */
    public function __construct(
        public readonly DialogReferenceData $dialog,
        public readonly string $title,
        #[DataCollectionOf(AccountProviderChoiceData::class)]
        public readonly array $providers,
        public readonly string $providerLabel,
        public readonly string $methodLabel,
        public readonly string $chooseHint,
        public readonly string $continueLabel,
        public readonly string $backLabel,
        public readonly string $connectLabel,
        public readonly string $connectedTitle,
        public readonly string $nameLabel,
        public readonly string $doneLabel,
        public readonly string $url,
        public readonly string $loginUrl,
        public readonly string $startingText,
        public readonly string $openingText,
        public readonly string $signInStepTitle,
        public readonly string $signInStepLine,
        public readonly string $openLinkLabel,
        public readonly string $codeStepTitle,
        public readonly string $deviceCodeText,
        public readonly string $devicePageText,
        public readonly string $codeLabel,
        public readonly string $codeHint,
        public readonly string $sendCodeLabel,
        public readonly string $waitingText,
        public readonly string $connectingText,
        public readonly string $failedTitle,
        public readonly string $tryAgainLabel,
    ) {}

    /**
     * The action that opens the dialog.
     */
    public static function addAction(): PageActionData
    {
        return PageActionData::dialog(__('agents.add_account_dialog.header_actions.label'), DialogReferenceData::to(self::class));
    }

    /**
     * The action that opens the dialog to sign in to an account again, which renews the login of that account.
     */
    public static function signInAgainAction(): PageActionData
    {
        return PageActionData::dialog(__('agents.add_account_dialog.sign_in_again_action.label'), DialogReferenceData::to(self::class));
    }

    /**
     * The header's actions of a page that adds accounts: Add account, in the top right.
     */
    public static function headerActions(): PageActionSetData
    {
        return PageActionSetData::withPrimary(self::addAction());
    }

    /**
     * The dialog as a page names it: what its action opens, and the component that draws it.
     */
    public static function pageDialog(): PageDialogData
    {
        return PageDialogData::onPage(self::class, self::COMPONENT, DialogReferenceData::to(self::class), []);
    }

    /**
     * The dialog with every provider, each with how its login is given.
     */
    public static function ofProviders(AccountProviderRegistry $registry): self
    {
        $providers = $registry->all();
        $url = route('setup.accounts.store');

        return self::builder()
            ->dialog(DialogReferenceData::to(self::class))
            ->title(__('agents.add_account_dialog.of_providers.title'))
            ->providers($providers)
            ->providerLabel(__('agents.add_account_dialog.of_providers.provider_label'))
            ->methodLabel(__('agents.add_account_dialog.of_providers.method_label'))
            ->chooseHint(__('agents.add_account_dialog.of_providers.choose_hint'))
            ->continueLabel(__('agents.add_account_dialog.of_providers.continue_label'))
            ->backLabel(__('agents.add_account_dialog.of_providers.back_label'))
            ->connectLabel(__('agents.add_account_dialog.of_providers.connect_label'))
            ->connectedTitle(__('agents.add_account_dialog.of_providers.connected_title'))
            ->nameLabel(__('agents.add_account_dialog.of_providers.name_label'))
            ->doneLabel(__('agents.add_account_dialog.of_providers.done_label'))
            ->url($url)
            ->loginUrl(route('accounts.logins.store'))
            ->startingText(__('agents.add_account_dialog.of_providers.starting_text'))
            ->openingText(__('agents.add_account_dialog.of_providers.opening_text'))
            ->signInStepTitle(__('agents.add_account_dialog.of_providers.sign_in_step_title'))
            ->signInStepLine(__('agents.add_account_dialog.of_providers.sign_in_step_line'))
            ->openLinkLabel(__('agents.add_account_dialog.of_providers.open_link_label'))
            ->codeStepTitle(__('agents.add_account_dialog.of_providers.code_step_title'))
            ->deviceCodeText(__('agents.add_account_dialog.of_providers.device_code_text'))
            ->devicePageText(__('agents.add_account_dialog.of_providers.device_page_text'))
            ->codeLabel(__('agents.add_account_dialog.of_providers.code_label'))
            ->codeHint(__('agents.add_account_dialog.of_providers.code_hint'))
            ->sendCodeLabel(__('agents.add_account_dialog.of_providers.send_code_label'))
            ->waitingText(__('agents.add_account_dialog.of_providers.waiting_text'))
            ->connectingText(__('agents.add_account_dialog.of_providers.connecting_text'))
            ->failedTitle(__('agents.add_account_dialog.of_providers.failed_title'))
            ->tryAgainLabel(__('agents.add_account_dialog.of_providers.try_again_label'))
            ->build();
    }
}
