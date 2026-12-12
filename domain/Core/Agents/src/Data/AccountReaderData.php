<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFormData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * An account as the reader beside its list shows it.
 */
final class AccountReaderData extends RecordReaderData
{
    private const string PROGRAM = 'Program';

    private const string CONNECTED = 'Connected';

    private const string LOGIN = 'Login';

    private const string HELD = 'Held by the journal';

    private const string LOCAL = 'On your own machine';

    private const string AGENTS = 'Agents on this account';

    private const string ONCE_REMOVED = 'Once it is removed';

    private const string REMOVE = 'Remove';

    private const string REMOVED = 'Account removed.';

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
        $login = $account->actor_id->isDefined() ? self::LOCAL : self::HELD;
        $connectedAt = (string) $account->created_at?->format(self::DATE_FORMAT);

        $lines = $agents->map(static fn (Agent $agent): ReaderLineData => ReaderLineData::from([
            'text' => $agent->name,
            'note' => $agent->model->key(),
        ]));

        $reader = self::titled($account->label)
            ->withMeta($account->provider->label())
            ->withField(self::PROGRAM, $account->provider->label())
            ->withField(self::CONNECTED, $connectedAt)
            ->withField(self::LOGIN, $login)
            ->withSecondaryFormAction(self::REMOVE, self::removalFormOf($account));

        if ($agents->isEmpty()) {
            return $reader;
        }

        return $reader
            ->withField(self::ONCE_REMOVED, self::consequenceOf($account, $next))
            ->withSection(self::AGENTS, $lines->values()->all());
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
            ->map(static fn (Account $other): string => "Its agents go on with {$other->label}.")
            ->getOrElse("Its agents wait until you connect another {$account->provider->label()} account.");
    }

    /**
     * The form that removes the account.
     */
    private static function removalFormOf(Account $account): CreationFormData
    {
        $values = [
            'after' => route('accounts.index', absolute: false),
            'notice' => self::REMOVED,
        ];

        $url = ReaderActionAddress::of(DeleteAccountCommand::class, $account->id, $values);

        return CreationFormData::confirm('accounts.remove', "Remove {$account->label}", self::REMOVE, $url);
    }
}
