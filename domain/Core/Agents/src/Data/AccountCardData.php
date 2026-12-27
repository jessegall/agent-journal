<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\AccountLimitsData;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Agents\Data\Builders\AccountCardDataBuilder;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One account as its card shows it: its plan and limits, its models and the tokens of this week.
 */
#[Buildable]
#[TypeScript]
final class AccountCardData extends JournalData implements Contextual
{
    use AccountCardDataBuilder;

    /**
     * @param  string  $id
     * @param  string  $name
     * @param  DriverMarkData  $mark
     * @param  string  $line  the provider with the subscription, when it is known
     * @param  string  $state
     * @param  Option<AccountLimitsData>  $accountLimits  none while no limit was reported
     * @param  AccountAgentsData  $agents
     * @param  string  $models
     * @param  string  $weeklyTokens
     * @param  string  $audience  who may use the account
     * @param  Option<MenuReferenceData>  $contextMenu  none for a viewer it was shared with
     * @param  Option<AccountSharingData>  $sharing  none for a local account or a viewer it was shared with
     * @param  Option<string>  $renameUrl  none for a viewer the account was shared with
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly DriverMarkData $mark,
        public readonly string $line,
        public readonly string $state,
        public readonly Option $accountLimits,
        public readonly AccountAgentsData $agents,
        public readonly string $models,
        public readonly string $weeklyTokens,
        public readonly string $audience,
        public readonly Option $contextMenu,
        public readonly Option $sharing,
        public readonly Option $renameUrl,
    ) {}

    /**
     * The card of the account, with the mark of its driver.
     *
     * @param  Account  $account
     * @param  DriverMarkData  $mark
     * @param  AccountAgentsData  $agents
     * @param  string  $audience
     * @param  bool  $isOwn
     * @param  Option<AccountSharingData>  $sharing
     * @return self
     */
    public static function fromAccount(
        Account $account,
        DriverMarkData $mark,
        AccountAgentsData $agents,
        string $audience,
        bool $isOwn,
        Option $sharing,
    ): self {
        return self::builder()
            ->id($account->id)
            ->name($account->label)
            ->mark($mark)
            ->line(self::lineOf($account))
            ->state(self::stateOf($account))
            ->accountLimits(AccountLimitsData::ofLimits($account->asResource()->usageLimits))
            ->agents($agents)
            ->models($account->provider->models()->line())
            ->weeklyTokens(self::weeklyTokensOf($account))
            ->audience($audience)
            ->contextMenu(Option::when(
                $isOwn,
                static fn (): MenuReferenceData => MenuReferenceData::to(AccountMenu::class, $account->id),
            ))
            ->sharing($sharing)
            ->renameUrl(Option::when($isOwn, static fn (): string => ReaderActionAddress::of(
                UpdateAccountCommand::class,
                $account->id,
            )))
            ->build();
    }

    /**
     * The provider of the account, with its subscription when its driver reported one.
     */
    private static function lineOf(Account $account): string
    {
        $label = $account->provider->label();

        return $account->subscription->map(self::subscriptionLine($label, ?))->getOrElse($label);
    }

    /**
     * The provider with the name of the subscription, such as Claude · Max plan.
     */
    private static function subscriptionLine(string $provider, string $subscription): string
    {
        return __('agents.account.subscription_line', [
            'provider' => $provider,
            'subscription' => Str::headline($subscription),
        ]);
    }

    /**
     * Where the login of the account is, in words.
     */
    private static function stateOf(Account $account): string
    {
        if ($account->isLocal()) {
            return __('agents.account.local');
        }

        return __('agents.account.signed_in');
    }

    /**
     * The tokens the account used this week in words, such as 4.1M tokens.
     */
    private static function weeklyTokensOf(Account $account): string
    {
        $tokens = $account->currentWeekTokens();
        $count = Number::abbreviate($tokens, maxPrecision: 1);

        return trans_choice('agents.account.used_tokens', $tokens, ['count' => $count]);
    }
}
