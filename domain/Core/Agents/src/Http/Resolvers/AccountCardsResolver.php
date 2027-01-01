<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\Data\AccountAgentsData;
use Domain\Core\Agents\Data\AccountCardData;
use Domain\Core\Agents\Data\AccountSharingData;
use Domain\Core\Agents\Data\AccountSignInData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AccountAudienceLine;
use Illuminate\Support\Collection;
use Override;

/**
 * The card of every account, the one added first on top.
 *
 * @implements PageResolver<list<AccountCardData>>
 */
#[ReadsWholeTable(
    'it reads the agents at work on every account, by their runs and the last message of their work',
    ['agents', 'driver_runs', 'messages'],
)]
final readonly class AccountCardsResolver implements PageResolver
{
    public function __construct(
        private DriverRegistry $drivers,
        private CurrentActor $current,
        private UserReader $users,
        private LoginFileWriter $logins,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<AccountCardData>
     */
    #[Override]
    public function resolve(): array
    {
        $working = Agent::query()->listed()->working()->get()->groupBy('account_id');
        $cards = [];

        $viewer = $this->current->actor();

        $userNames = new Collection($this->users->all())
            ->mapWithKeys(static fn (Actor $user): array => [$user->actorId() => $user->name()])
            ->all();

        $accounts = Account::query()->allowedFor($viewer->actorId())->newestFirst()->get();

        $accountIds = $accounts->map(static fn (Account $account): string => $account->id)->values()->all();

        $signIns = AccountLogin::query()->latestRenewalOf($accountIds)->get()->keyBy(
            static fn (AccountLogin $login): string => $login->account_id->get(),
        );

        foreach ($accounts->reverse() as $account) {
            $agents = AccountAgentsData::ofWorking($working->get($account->id, new Collection()));
            $latest = Option::fromValue($signIns->get($account->id));

            $cards[] = $this->cardOf($account, $agents, $viewer, $userNames, $latest);
        }

        return $cards;
    }

    /**
     * The card of the account with the agents on it, and the mark of its provider's driver.
     *
     * @param  Account  $account
     * @param  AccountAgentsData  $agents
     * @param  Actor  $viewer
     * @param  array<string, string>  $userNames
     * @param  Option<AccountLogin>  $latest  the latest sign-in to the account again
     * @return AccountCardData
     */
    private function cardOf(
        Account $account,
        AccountAgentsData $agents,
        Actor $viewer,
        array $userNames,
        Option $latest = new None(),
    ): AccountCardData {
        $mark = $this->drivers->markOf($account->provider->agentDriver());
        $audience = AccountAudienceLine::of($account, $viewer, $userNames);
        $isOwn = $account->isOwnedBy($viewer);

        $sharing = Option::when(
            $isOwn && ! $account->isLocal(),
            static fn (): AccountSharingData => AccountSharingReader::forAccount($account, $userNames),
        );

        return AccountCardData::fromAccount(
            $account,
            $mark,
            $agents,
            $audience,
            $isOwn,
            $sharing,
            $this->signInOf($account, $isOwn, $latest),
        );
    }

    /**
     * Why the account needs a sign-in; none for one that works.
     *
     * @param  Account  $account
     * @param  bool  $isOwn
     * @param  Option<AccountLogin>  $latest
     * @return Option<AccountSignInData>
     */
    private function signInOf(Account $account, bool $isOwn, Option $latest = new None()): Option
    {
        if ($this->isSignedOut($account)) {
            return new Some(AccountSignInData::ofSignedOut($account->id, $latest, $isOwn));
        }

        return Option::when(
            $account->sign_in_refused_at->isDefined(),
            static fn (): AccountSignInData => AccountSignInData::ofRefused($account->id, $latest, $isOwn),
        );
    }

    /**
     * Whether the journal holds the account's sign-in no longer.
     *
     * @param  Account  $account
     * @return bool
     */
    private function isSignedOut(Account $account): bool
    {
        return ! $account->isLocal() && ! $this->logins->hasLogin($account->id, $account->provider);
    }
}
