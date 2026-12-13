<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * An account as the reader beside its list shows it.
 */
final class AccountReaderData extends RecordReaderData
{
    private const string DATE_FORMAT = 'j F Y';

    /**
     * The account with its program, when it was connected, the agents on it and the way to remove it.
     *
     * @param  Collection<int, Agent>  $agents
     * @param  Option<Account>  $next  the account its agents go on with; none when the provider has no other
     * @return RecordReaderData
     */
    public static function ofAccount(Account $account, Collection $agents, Option $next): RecordReaderData
    {
        $login = $account->actor_id->isDefined() ? __('agents.account.local') : __('agents.account.held');
        $connectedAt = (string) $account->created_at?->format(self::DATE_FORMAT);

        $lines = $agents->map(static fn (Agent $agent): ReaderLineData => ReaderLineData::from([
            'text' => $agent->name,
            'note' => $agent->model->key(),
        ]));

        $reader = self::titled($account->label)
            ->withMeta($account->provider->label())
            ->withField(__('agents.account.program'), $account->provider->label())
            ->withField(__('agents.account.connected'), $connectedAt)
            ->withField(__('agents.account.login'), $login)
            ->withContextMenu(null, self::menuOf($account));

        if ($agents->isEmpty()) {
            return $reader;
        }

        return $reader
            ->withField(__('agents.account.once_removed'), self::consequenceOf($account, $next))
            ->withSection(__('agents.account.agents'), $lines->values()->all());
    }

    /**
     * What the agents on the account do once it is removed.
     *
     * @param  Option<Account>  $next
     * @return string
     */
    private static function consequenceOf(Account $account, Option $next): string
    {
        return $next
            ->map(static fn (Account $other): string => __('agents.account.consequence_of', ['label' => $other->label]))
            ->getOrElse(__('agents.account.consequence_of.get_or_else', ['label' => $account->provider->label()]));
    }

    /**
     * The action that removes the account, once it is confirmed.
     */
    private static function removalOf(Account $account): PageActionData
    {
        $href = ReaderActionAddress::of(DeleteAccountCommand::class, $account->id, ['notice' => __('agents.account.removed')]);

        return PageActionData::post(__('agents.account.remove'), $href)->withConfirm(__('agents.account.removal_of.with_confirm', ['label' => $account->label]));
    }

    /**
     * The menu of the account: its removal.
     */
    private static function menuOf(Account $account): MenuData
    {
        $removal = self::removalOf($account);
        $group = MenuGroupData::ofActions('related', [$removal]);

        return MenuData::forSubject('account', $account->id, [$group]);
    }
}
