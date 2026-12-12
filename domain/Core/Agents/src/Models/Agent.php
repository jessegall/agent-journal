<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Casts\DriverCast;
use App\Engine\Drivers\Casts\DriverEffortCast;
use App\Engine\Drivers\Casts\DriverModelCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Sessions\SessionSettings;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Core\Actors\Data\UpdateActorData;
use Domain\Core\Agents\Data\AgentActionsData;
use Domain\Core\Agents\Data\AgentListItemData;
use Domain\Core\Agents\Data\AgentReaderData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Events\AgentCreated;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentUpdated;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * The named, numbered profile of one actor: the root of the Agents domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property class-string<Driver> $driver
 * @property DriverModel $model
 * @property string $account_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property DriverEffort $effort
 * @property Option<string> $project_id
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> onAccount(string $accountId)
 * @method static \App\Engine\Domains\ModelQuery<static> outsideAccounts(list<string> $accountIds)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('agents')]
final class Agent extends RootModel implements ActionableRecord, ListedRecord, ReadableRecord
{
    use BelongsToOneActor;
    use MatchesWords;

    protected const string WORDS_COLUMN = 'name';

    private const int NAME_MAX_LENGTH = 120;

    /**
     * The start of the name an agent gets when none is given, before its number.
     */
    private const string DEFAULT_NAME_PREFIX = 'Agent ';

    /**
     * The folder the agent works in inside its container: the agent image's scratch folder.
     */
    public const string WORKING_FOLDER = '/projects/scratch';

    /**
     * @column driver class-string<\App\Engine\Drivers\Contracts\Driver>
     * @column model \App\Engine\Drivers\Contracts\DriverModel
     * @column effort \App\Engine\Drivers\Contracts\DriverEffort
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'driver' => DriverCast::class,
            'model' => DriverModelCast::class,
            'effort' => DriverEffortCast::class,
            'project_id' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new agent for an actor that has none yet, with the next agent number.
     *
     * @param  Option<string>  $projectId
     * @return self
     */
    public static function create(Actor $actor, string $accountId, CreateAgentData $data, Option $projectId): self
    {
        self::assertActorFree($actor);

        $agent = new self();
        $agent->setCreateData($actor, $data);
        $agent->setCreateIds($accountId, $projectId);
        $agent->save();
        $agent->raise(new AgentCreated($agent->id, $agent->actor_id, $agent->number, $agent->name));

        return $agent;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the agent's name and raises the update.
     */
    public function updateWith(UpdateAgentData $data): void
    {
        if (! $data->name instanceof Optional) {
            $this->name = trim($data->name);
            self::assertValidName($this->name);
        }

        if (! $data->model instanceof Optional) {
            $this->model = $this->provider()->modelOf($data->model);
        }

        if (! $data->effort instanceof Optional) {
            $this->effort = $this->provider()->effortOf($data->effort);
        }

        if (! $this->isDirty()) {
            return;
        }

        $this->save();
        $this->raise(new AgentUpdated($this->id, $this->actor_id, $this->number, $this->name));
    }

    /**
     * Moves the agent to another account, which its next turn runs on.
     */
    public function moveTo(Account $account): void
    {
        $this->account_id = $account->id;
        $this->save();
        $this->raise(new AgentUpdated($this->id, $this->actor_id, $this->number, $this->name));
    }

    /**
     * Removes the agent; its actor stays.
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new AgentDeleted($this->id, $this->actor_id, $this->number));

        return $deleted;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the agent's program signs in with a login of the account's provider.
     */
    public function runsOn(Account $account): bool
    {
        return $this->provider()->key() === $account->provider->key();
    }

    // ----------[ Getters ]----------

    #[Override]
    public function asResource(): AgentResource
    {
        return AgentResource::from($this);
    }

    /**
     * The agent with its driver, its model and the actor it is the profile of.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return AgentReaderData::from($this);
    }

    /**
     * The actor of the agent goes by the agent's name.
     */
    public function actorData(): UpdateActorData
    {
        return UpdateActorData::from(['name' => $this->name]);
    }

    /**
     * An agent as an item of the agents list, with its number and name.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return AgentListItemData::from($this);
    }

    /**
     * How the agent runs a turn in an inbox: its driver, account, model and effort, in the scratch folder, with the
     * folders of uploaded files given.
     *
     * @param  list<Mount>  $mounts
     * @return SessionSettings
     */
    public function sessionSettingsFor(string $inboxId, array $mounts): SessionSettings
    {
        $subject = InboxSubject::of($inboxId);

        return new SessionSettings(
            $this->driver,
            $this->account_id,
            $this->model,
            $this->effort,
            self::WORKING_FOLDER,
            $subject,
            $mounts,
        );
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a name that is empty or too long.
     */
    private static function assertValidName(string $name): void
    {
        RequiredText::assertFits($name, self::NAME_MAX_LENGTH, AgentRefused::invalidName(...));
    }

    /**
     * Refuses an actor that is an agent already.
     */
    private static function assertActorFree(Actor $actor): void
    {
        if (self::query()->ofActor($actor)->exists()) {
            throw AgentRefused::actorAlreadyUsed($actor->getKey());
        }
    }

    // ----------[ Internals ]----------

    /**
     * Fills the new agent of the actor with the next number, its name and what the data says it runs on.
     */
    private function setCreateData(Actor $actor, CreateAgentData $data): void
    {
        $this->actor_id = $actor->getKey();
        $this->number = NumberAllocator::of(self::class)->next();
        $this->name = self::nameOf($data, $this->number);
        $this->driver = $data->driver;
        $this->model = $this->provider()->modelOf($data->model);
        $this->effort = $this->provider()->effortOf($data->effort);
    }

    /**
     * Fills the new agent with the account it runs on and the project it works in.
     *
     * @param  Option<string>  $projectId
     * @return void
     */
    private function setCreateIds(string $accountId, Option $projectId): void
    {
        $this->account_id = $accountId;
        $this->project_id = $projectId;
    }

    /**
     * The name the data gives a new agent, or Agent and its number when it gives none.
     */
    private static function nameOf(CreateAgentData $data, int $number): string
    {
        if ($data->name instanceof Optional) {
            return self::DEFAULT_NAME_PREFIX.$number;
        }

        $name = trim($data->name);
        self::assertValidName($name);

        return $name;
    }

    /**
     * The provider whose program the agent's driver runs.
     */
    private function provider(): AccountProvider
    {
        $provider = $this->driver::provider();

        return new $provider();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the agents of the actors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function ofActorIds(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Limits the query to the agents whose account is none of these, such as one that was deleted.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $accountIds
     */
    #[Scope]
    protected function outsideAccounts(Builder $query, array $accountIds): void
    {
        $query->whereNotIn('account_id', $accountIds);
    }

    /**
     * Limits the query to the agents on the account.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onAccount(Builder $query, string $accountId): void
    {
        $query->where('account_id', $accountId);
    }

    /**
     * Orders the agents by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * The agent's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return AgentActionsData::from($this);
    }
}
