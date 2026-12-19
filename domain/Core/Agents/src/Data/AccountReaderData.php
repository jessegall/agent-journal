<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Core\Agents\Http\Menus\AccountMenu;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;

/**
 * An account as the reader beside its list shows it.
 */
final class AccountReaderData extends RecordReaderData
{
    /**
     * The date format.
     */
    private const string DATE_FORMAT = 'j F Y';

    /**
     * The account with its program, when it was connected, the agents on it and the way to remove it.
     *
     * @param  Account  $account
     * @param  Collection<int, Agent>  $agents
     * @param  Option<Account>  $next  the account its agents go on with; none when the provider has no other
     * @return RecordReaderData
     */
    public static function ofAccount(Account $account, Collection $agents, Option $next = new None()): RecordReaderData
    {
        $login = $account->actor_id->isDefined() ? __('agents.account.local') : __('agents.account.held');
        $connectedAt = (string) $account->created_at?->format(self::DATE_FORMAT);

        $lines = $agents->map(static fn (Agent $agent): ReaderLineData => ReaderLineData::from([
            'text' => $agent->name,
            'note' => $agent->model->key(),
        ]));

        $menu = MenuReferenceData::to(AccountMenu::class, $account->id);

        $reader = self::titled($account->label)
            ->withIcon(Icon::Accounts)
            ->withMeta($account->provider->label())
            ->withField(__('agents.account.program'), $account->provider->label())
            ->withField(__('agents.account.connected'), $connectedAt)
            ->withField(__('agents.account.login'), $login)
            ->withField(__('agents.account.used_this_week'), self::usageOf($account))
            ->withContextMenu($menu, AccountMenu::ofAccount($account));

        if ($agents->isEmpty()) {
            return $reader->withEmptyText(__('agents.account.no_agents'));
        }

        return $reader
            ->withField(__('agents.account.once_removed'), self::consequenceOf($account, $next))
            ->withSection(__('agents.account.agents'), $lines->values()->all());
    }

    /**
     * The tokens the account's turns used in the current week, written out for the reader.
     */
    private static function usageOf(Account $account): string
    {
        $tokens = $account->currentWeekTokens();
        $count = number_format($tokens);

        return trans_choice('agents.account.used_tokens', $tokens, ['count' => $count]);
    }

    /**
     * What the agents on the account do once it is removed.
     *
     * @param  Account  $account
     * @param  Option<Account>  $next
     * @return string
     */
    private static function consequenceOf(Account $account, Option $next = new None()): string
    {
        return $next
            ->map(static fn (Account $other): string => __('agents.account.consequence_of', ['label' => $other->label]))
            ->getOrElse(__('agents.account.consequence_of.get_or_else', ['label' => $account->provider->label()]));
    }
}
