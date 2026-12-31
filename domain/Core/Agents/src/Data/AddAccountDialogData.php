<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use Domain\Core\Agents\Data\Builders\AddAccountDialogDataBuilder;
use Domain\Core\Agents\Data\Builders\AddAccountDialogDataBuilding;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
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
     * @param  string  $title
     * @param  list<AccountProviderChoiceData>  $providers
     * @param  string  $providerLabel
     * @param  string  $continueLabel
     * @param  string  $backLabel
     * @param  string  $connectedTitle
     * @param  string  $nameLabel
     * @param  string  $doneLabel
     * @param  string  $loginUrl
     * @param  string  $startingText
     * @param  string  $preparingText
     * @param  string  $dockerAwayText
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
     * @param  bool  $isRenewal  whether it signs in to an account again
     * @param  Option<string>  $accountId  the account it signs in to again; none for a new one
     * @param  Option<string>  $lastFailure  why the latest sign-in to that account failed; none when it did not
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(AccountProviderChoiceData::class)]
        public readonly array $providers,
        public readonly string $providerLabel,
        public readonly string $continueLabel,
        public readonly string $backLabel,
        public readonly string $connectedTitle,
        public readonly string $nameLabel,
        public readonly string $doneLabel,
        public readonly string $loginUrl,
        public readonly string $startingText,
        public readonly string $preparingText,
        public readonly string $dockerAwayText,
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
        public readonly bool $isRenewal,
        public readonly Option $accountId = new None(),
        public readonly Option $lastFailure = new None(),
    ) {}

    /**
     * The action that opens the dialog.
     */
    public static function addAction(): PageActionData
    {
        return PageActionData::dialog(
            __('agents.add_account_dialog.header_actions.label'),
            DialogReferenceData::to(AddAccountDialog::class),
        );
    }

    /**
     * The action that opens the dialog to sign in to an account again, which renews the login of that account.
     */
    public static function signInAgainAction(string $accountId): PageActionData
    {
        return PageActionData::dialog(
            __('agents.add_account_dialog.sign_in_again_action.label'),
            DialogReferenceData::forRecord(AddAccountDialog::class, $accountId),
        );
    }

    /**
     * The header's actions of a page that adds accounts: Add account, in the top right.
     */
    public static function headerActions(): PageActionSetData
    {
        return PageActionSetData::withPrimary(self::addAction());
    }

    /**
     * The dialog with every provider, each with how its login is given.
     */
    public static function ofProviders(AccountProviderRegistry $registry): self
    {
        return self::offering(__('agents.add_account_dialog.of_providers.title'), $registry->all())->build();
    }

    /**
     * The dialog that signs in to the account again, which keeps its name and its agents.
     *
     * @param  Account  $account
     * @param  Option<string>  $lastFailure
     * @return self
     */
    public static function ofAccount(Account $account, Option $lastFailure = new None()): self
    {
        return self::offering(__('agents.add_account_dialog.of_account.title', ['label' => $account->label]), [
            $account->provider,
        ])
            ->isRenewal(true)
            ->accountId(new Some($account->id))
            ->lastFailure($lastFailure)
            ->build();
    }

    /**
     * The dialog under the title, with the providers to choose from.
     *
     * @param  string  $title
     * @param  list<AccountProvider>  $providers
     * @return AddAccountDialogDataBuilding
     */
    private static function offering(string $title, array $providers): AddAccountDialogDataBuilding
    {
        return self::builder()
            ->title($title)
            ->providers($providers)
            ->providerLabel(__('agents.add_account_dialog.of_providers.provider_label'))
            ->continueLabel(__('agents.add_account_dialog.of_providers.continue_label'))
            ->backLabel(__('core.frontend.words.back'))
            ->connectedTitle(__('agents.add_account_dialog.of_providers.connected_title'))
            ->nameLabel(__('agents.add_account_dialog.of_providers.name_label'))
            ->doneLabel(__('agents.add_account_dialog.of_providers.done_label'))
            ->loginUrl(route('accounts.logins.store'))
            ->startingText(__('agents.add_account_dialog.of_providers.starting_text'))
            ->preparingText(__('agents.add_account_dialog.of_providers.preparing_text'))
            ->dockerAwayText(__('agents.add_account_dialog.of_providers.docker_away_text'))
            ->openingText(__('agents.add_account_dialog.of_providers.opening_text'))
            ->signInStepTitle(__('agents.add_account_dialog.sign_in.title'))
            ->signInStepLine(__('agents.add_account_dialog.sign_in.line'))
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
            ->tryAgainLabel(__('core.frontend.words.try_again'));
    }
}
