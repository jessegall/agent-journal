<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginFailure;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Enums\StateTone;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why an account cannot be used until someone signs in, and the button that helps.
 */
#[TypeScript]
final class AccountSignInData extends JournalData
{
    /**
     * @param  string  $label
     * @param  StateTone  $tone
     * @param  Option<PageActionData>  $action  none for a viewer the account was shared with
     */
    public function __construct(
        public readonly string $label,
        public readonly StateTone $tone,
        public readonly Option $action = new None(),
    ) {}

    /**
     * The state of an account that holds no login, from its latest sign-in.
     *
     * @param  string  $accountId
     * @param  Option<AccountLogin>  $latest
     * @param  bool  $isOwn
     * @return self
     */
    public static function ofSignedOut(string $accountId, Option $latest, bool $isOwn): self
    {
        return self::ofSignIn($accountId, $latest, $isOwn)->getOrCall(
            static fn (): self => self::showing('signed_out', StateTone::Warn, 'sign_in', $accountId, $isOwn),
        );
    }

    /**
     * The state of an account whose sign-in the provider refused, from its latest sign-in.
     *
     * @param  string  $accountId
     * @param  Option<AccountLogin>  $latest
     * @param  bool  $isOwn
     * @return self
     */
    public static function ofRefused(string $accountId, Option $latest, bool $isOwn): self
    {
        return self::ofSignIn($accountId, $latest, $isOwn)->getOrCall(
            static fn (): self => self::showing('refused', StateTone::Danger, 'sign_in_again', $accountId, $isOwn),
        );
    }

    /**
     * The state of a sign-in that runs or failed; none for any other.
     *
     * @param  string  $accountId
     * @param  Option<AccountLogin>  $latest
     * @param  bool  $isOwn
     * @return Option<self>
     */
    private static function ofSignIn(string $accountId, Option $latest, bool $isOwn): Option
    {
        $live = $latest->filter(static fn (AccountLogin $login): bool => $login->status->isLive());

        if ($live->isDefined()) {
            return new Some(self::showing('signing_in', StateTone::Busy, 'continue', $accountId, $isOwn));
        }

        $failed = $latest->filter(
            static fn (AccountLogin $login): bool => $login->status->is(AccountLoginStatus::Failed),
        );

        foreach ($failed as $login) {
            $label = match ($login->failure_type->getOrElse(false)) {
                AccountLoginFailure::WrongCode => 'wrong_code',
                AccountLoginFailure::Expired => 'expired',
                default => 'failed',
            };

            return new Some(self::showing($label, StateTone::Danger, 'try_again', $accountId, $isOwn));
        }

        return new None();
    }

    /**
     * The state under the words of the keys, with its button for the owner.
     */
    private static function showing(
        string $state,
        StateTone $tone,
        string $button,
        string $accountId,
        bool $isOwn,
    ): self {
        $action = Option::when($isOwn, static fn (): PageActionData => PageActionData::dialog(
            __("agents.account.sign_in.button.{$button}"),
            DialogReferenceData::forRecord(AddAccountDialog::class, $accountId),
        ));

        return new self(__("agents.account.sign_in.state.{$state}"), $tone, $action);
    }
}
