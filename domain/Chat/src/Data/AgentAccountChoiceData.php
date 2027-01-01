<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Accounts\Events\AccountListEvent;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Attributes\ChangedBy;
use Domain\Core\Agents\Contracts\AgentContract;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An account an agent may run on: its name, its provider's mark, and the models and efforts it offers, the defaults first.
 */
#[TypeScript]
#[ChangedBy(AccountListEvent::class)]
final class AgentAccountChoiceData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $label
     * @param  DriverMarkData  $mark
     * @param  string  $driver  the key of its provider, as a profile names it
     * @param  list<AgentChoiceData>  $models
     * @param  list<AgentChoiceData>  $efforts  from the lowest to the highest
     * @param  string  $defaultEffort  the effort a new chat starts on
     * @param  Option<string>  $usage  how much of its fullest limit is used; none when no limit was reported
     * @param  Option<string>  $note  what the agent loses with this account, such as its session
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
        public readonly DriverMarkData $mark,
        public readonly string $driver,
        #[DataCollectionOf(AgentChoiceData::class)]
        public readonly array $models,
        #[DataCollectionOf(AgentChoiceData::class)]
        public readonly array $efforts,
        public readonly string $defaultEffort,
        public readonly Option $usage = new None(),
        public readonly Option $note = new None(),
    ) {}

    /**
     * The choice of an account, with its provider's models and efforts.
     */
    public static function fromAccount(AccountContract $account): self
    {
        $provider = $account->provider;
        $mark = $provider->mark();
        $models = array_values(AgentChoiceData::collect($provider->models()->all()));
        $efforts = array_values(AgentChoiceData::collect($provider->models()->efforts()));
        $defaultEffort = $provider->models()->defaultEffortKey();

        return new self(
            $account->id,
            $account->label,
            $mark,
            $provider->key(),
            $models,
            $efforts,
            $defaultEffort,
            self::usageOf($account),
        );
    }

    /**
     * The choice that stands for the sign-in of the user's machine: their local account, or else one of the journal of
     * that provider, whose use says nothing about the machine.
     */
    public static function ofMachineSignIn(AccountContract $account): self
    {
        $choice = self::fromAccount($account);

        return clone ($choice, [
            'label' => __('chat.agent_menu.machine_sign_in'),
            'usage' => $account->isLocal ? $choice->usage : new None(),
        ]);
    }

    /**
     * The choice of an account for an agent that already works, with whether it takes up an earlier session there.
     *
     * @param  AgentContract  $agent
     * @param  AccountContract  $account
     * @param  list<class-string<Driver>>  $keptDrivers  the drivers the agent has a session on
     * @return self
     */
    public static function forAgent(AgentContract $agent, AccountContract $account, array $keptDrivers = []): self
    {
        $provider = $agent->driver::provider();
        $isOfOther = ! $account->provider instanceof $provider;

        $isKept = $agent->driver::driverOn($account)
            ->filter(in_array(?, $keptDrivers, true))
            ->isDefined();

        $noteKey = $isKept ? 'chat.agent_menu.earlier_session' : 'chat.agent_menu.new_session';

        return clone (self::fromAccount($account), [
            'label' => $account->isLocal ? __('chat.agent_menu.machine_sign_in') : $account->label,
            'note' => Option::when($isOfOther, __($noteKey)),
        ]);
    }

    /**
     * How much of the fullest limit of the account that still counts is used.
     *
     * @param  AccountContract  $account
     * @return Option<string>
     */
    private static function usageOf(AccountContract $account): Option
    {
        $percent = new Collection($account->usageLimits)
            ->reject(static fn (UsageLimitData $limit): bool => $limit->isOver())
            ->max('usedPercent');

        return Option::fromValue($percent)
            ->map(static fn (int $used): string => __('chat.agent_menu.used', ['percent' => $used]));
    }
}
