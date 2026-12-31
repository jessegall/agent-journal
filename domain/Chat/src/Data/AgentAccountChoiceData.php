<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Events\AccountListEvent;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Http\Attributes\ChangedBy;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An account a new chat's agent may run on: its name, its provider's mark, and the models and efforts it offers, the
 * defaults first.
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
        );
    }
}
