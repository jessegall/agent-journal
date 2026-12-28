<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Actors\UserActorType;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Concerns\TracksText;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Casts\CurrentModelNameCast;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileActionsData;
use Domain\Profiles\Data\ProfileAddressData;
use Domain\Profiles\Data\ProfileListItemData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Data\RequestAddressesData;
use Domain\Profiles\Data\SwitchProfileInstructionData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Dto\CreateHiddenProfileData;
use Domain\Profiles\Events\ProfileAddressesOpened;
use Domain\Profiles\Events\ProfileAgentAdded;
use Domain\Profiles\Events\ProfileCreated;
use Domain\Profiles\Events\ProfileDeleted;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Events\ProfileHiddenValuesUpdated;
use Domain\Profiles\Events\ProfileInstructionSwitched;
use Domain\Profiles\Events\ProfileUpdated;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Http\Dialogs\ProfilePreviewDialog;
use Domain\Profiles\Models\Concerns\Api\ProfileRelationApi;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Support\AddressPermission;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The settings an agent starts with: which driver, model and effort it runs on, and the brief it starts from. The root of the Profiles domain.
 *
 * @implements ApiRecordProvider<ProfileResource>
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property AccountProvider $driver
 * @property string $model
 * @property string $brief
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_main_agent
 * @property ProfileAccessData $access
 * @property DataCollection<int, ProfileRequirementData> $requirements
 * @property ClearableOption<string> $key
 * @property string|null $text_digest
 * @property ClearableOption<string> $text_actor_id
 * @property string $effort
 * @property list<string> $excluded_instructions
 * @property string|null $shipped_key
 * @property ClearableOption<string> $toolkit_image_id
 * @property-read Collection<int, AgentProfile> $agents
 * @property-read int|null $agents_count
 * @property-read Models\Actor|null $textActor
 * @property-read Collection<int, AddressRequest> $waitingAddressRequests
 * @property-read int|null $waiting_address_requests_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forAgent(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forAgents(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forMainAgent()
 * @method static \App\Engine\Domains\ModelQuery<static> hidden()
 * @method static \App\Engine\Domains\ModelQuery<static> hiddenAs(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> mainAgentFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> offered()
 * @method static \App\Engine\Domains\ModelQuery<static> orderedByName()
 * @method static \App\Engine\Domains\ModelQuery<static> pickingImage(string $imageId)
 * @method static \App\Engine\Domains\ModelQuery<static> pickingImages(list<string> $imageIds)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> selectAgentActorIds()
 * @method static \App\Engine\Domains\ModelQuery<static> shippedAs(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> shippedOutside(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withWaitingAddresses()
 *
 * @mixin \Eloquent
 */
#[TakesComments]
#[Table('profiles')]
#[SequenceNumber('number')]
#[Searchable('name', 'brief')]
#[ReloadSignal(ProfileEvent::class)]
#[Dialog(ProfilePreviewDialog::class)]
#[Mentionable(['profile'], [
    'number' => ColumnMatch::Number,
    'name' => ColumnMatch::CloseText,
])]
final class Profile extends RootModel implements
    ActionableRecord,
    ApiRecordProvider,
    ListedRecord,
    ReadableRecord,
    SearchableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;
    use ProfileRelationApi;
    use TracksText;

    /**
     * The name of the profile the journal ships as the default, chosen first on the New chat page.
     */
    public const string DEFAULT_NAME = 'Coordinator';

    /**
     * The key the journal ships that profile under.
     */
    public const string DEFAULT_KEY = 'main-agent';

    /**
     * The most characters a profile's name holds.
     */
    private const int NAME_MAXIMUM = 120;

    protected const string WORDS_COLUMN = 'name';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_main_agent' => false,
        'access' => '{}',
        'requirements' => '[]',
        'excluded_instructions' => '[]',
    ];

    /**
     * The key of a profile the journal comes with is internal to the domain.
     *
     * @var list<string>
     */
    protected $hidden = ['shipped_key'];

    /**
     * @column access ProfileAccessData
     * @column excluded_instructions list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'key' => ClearableOption::class,
            'text_actor_id' => ClearableOption::class,
            'driver' => AccountProvider::class,
            'model' => CurrentModelNameCast::class,
            'is_main_agent' => 'boolean',
            'access' => ProfileAccessData::class,
            'requirements' => DataCollection::asCast(ProfileRequirementData::class),
            'excluded_instructions' => 'array',
            'toolkit_image_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new profile with the next profile number.
     */
    public static function create(Actor $actor, CreateProfileData $data): self
    {
        $profile = new self();

        $profile->fillFromData($data, self::columnValueOf(...));

        $profile->keepAddressPermission($actor, ProfileAccessData::from());
        $profile->keepAddresses($actor, ProfileAccessData::from());
        $profile->keepGrants($actor, ProfileAccessData::from());

        $profile->setActor($actor);
        $profile->saveWhenValid();

        $profile->raise(new ProfileCreated($profile->id, $profile->number));

        return $profile;
    }

    /**
     * A new profile the journal uses itself, found by its key.
     */
    public static function createHidden(Actor $actor, CreateHiddenProfileData $data): self
    {
        $profile = new self();

        $profile->fillFromData($data->profile);

        $profile->key = $data->key;

        $profile->setActor($actor);
        $profile->saveWhenValid();

        $profile->raise(new ProfileCreated($profile->id, $profile->number));

        return $profile;
    }

    /**
     * A new profile the journal ships, found again by its shipped key.
     */
    public static function createShipped(Actor $actor, string $shippedKey, CreateProfileData $data): self
    {
        $profile = new self();

        $profile->fillFromData($data);

        $profile->shipped_key = $shippedKey;

        $profile->setActor($actor);
        $profile->saveWhenValid();

        $profile->raise(new ProfileCreated($profile->id, $profile->number));

        return $profile;
    }

    /**
     * The number the next profile gets.
     */
    public static function upcomingNumber(): int
    {
        return SequenceNumber::upcomingOf(new self());
    }

    // ----------[ Mutations ]----------

    /**
     * Gives a profile the journal ships the values this version ships it with; nothing when it has them already.
     */
    public function updateShipped(CreateProfileData $data): void
    {
        $this->fillFromData(UpdateProfileData::fromCreateProfileData($data));

        if (! $this->isDirty()) {
            return;
        }

        $this->saveWhenValid();

        $this->raise(new ProfileUpdated($this->id, $this->number));
    }

    /**
     * Takes away a profile the journal no longer ships, unless agents still work on it, who keep it.
     */
    public function removeShipped(): void
    {
        if ($this->hasAgents()) {
            return;
        }

        parent::delete();

        $this->raise(new ProfileDeleted($this->id, $this->number));
    }

    /**
     * Changes the profile by the given values and raises its update event. Only a user changes what its agents may use of
     * other parts of the journal.
     */
    public function updateWith(Actor $actor, UpdateProfileData $data): void
    {
        $this->assertOffered();
        $this->assertNotShipped();

        $access = $this->access;

        $this->fillFromData($data, self::columnValueOf(...));
        $this->startOnChangedDriver($data);

        $this->keepAddressPermission($actor, $access);
        $this->keepAddresses($actor, $access);
        $this->keepGrants($actor, $access);

        $this->saveWhenValid();

        $this->raise(new ProfileUpdated($this->id, $this->number));
    }

    /**
     * Requests those of the addresses the profile does not have yet, for which a user decides by the reason; one that
     * waits already gets the agent added to it.
     *
     * @param  Actor  $actor
     * @param  CreateProfileData|UpdateProfileData  $data  what the agent gave for the profile
     * @param  Option<string>  $reason
     */
    public function requestAddresses(
        Actor $actor,
        CreateProfileData|UpdateProfileData $data,
        Option $reason = new None(),
    ): void {
        $given = $data->access instanceof Optional ? [] : $data->access->addresses;
        $requested = ProfileAddressData::without($given, $this->access->addresses);

        foreach ($this->allWaitingAddressRequests() as $waiting) {
            $left = ProfileAddressData::without($requested, $waiting->addresses->items());

            if (count($left) < count($requested)) {
                $waiting->addActor($actor);
            }

            $requested = $left;
        }

        if ($requested !== []) {
            $this->createRequestOf($actor, $requested, $reason);
        }
    }

    /**
     * Ends the requests for addresses a user has opened by hand meanwhile.
     */
    public function endOpenedRequests(): void
    {
        foreach ($this->allWaitingAddressRequests() as $waiting) {
            $waiting->endWhenOpen($this->access);
        }
    }

    /**
     * Lets the agents of the profile reach the addresses too.
     *
     * @param  list<ProfileAddressData>  $addresses
     */
    public function openAddresses(array $addresses): void
    {
        $this->access = $this->access->withAddedAddresses($addresses);

        $this->save();

        $this->raise(new ProfileAddressesOpened($this->id, $this->number));
    }

    /**
     * Gives the agents of the profile the instruction, or leaves it out for them.
     */
    public function switchInstruction(SwitchProfileInstructionData $data): void
    {
        $this->assertOffered();

        $others = array_values(array_diff($this->excluded_instructions, [$data->instructionKey]));

        $this->excluded_instructions = $data->isGiven ? $others : [...$others, $data->instructionKey];

        $this->save();

        $this->raise(new ProfileInstructionSwitched($this->id, $this->number));
    }

    /**
     * Gives the hidden profile the values its part of the journal brings.
     */
    public function updateHidden(CreateProfileData $data): void
    {
        $this->fillFromData(UpdateProfileData::fromCreateProfileData($data));
        $this->saveWhenValid();

        $this->raise(new ProfileHiddenValuesUpdated($this->id, $this->number));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $this->assertOffered();
        $this->assertNotShipped();

        $deleted = (bool) parent::delete();

        $this->raise(new ProfileDeleted($this->id, $this->number));

        return $deleted;
    }

    /**
     * Puts the agent on the profile for the actor; refused for a profile the journal uses itself, and for an agent that has
     * a profile.
     *
     * @param  Actor  $actor
     * @param  Actor  $agent
     * @param  Option<self>  $current  the profile the agent works by
     * @param  Option<DriverRunContract>  $newestRun  the newest run of the agent; none when it has not started yet
     */
    public function addAgent(
        Actor $actor,
        Actor $agent,
        Option $current = new None(),
        Option $newestRun = new None(),
    ): void {
        $this->assertAgentsCanJoin();
        $this->assertAgentIsFree($current);

        if ($newestRun->isDefined()) {
            $this->assertOpenedByUser($actor);
        }

        $this->createAgent($agent);

        $this->raise(new ProfileAgentAdded($this->id, $this->number, $agent->actorId()));
    }

    /**
     * Puts an agent of the part of the journal that brings this hidden profile on it.
     */
    public function addHiddenAgent(Actor $agent): void
    {
        $this->createAgent($agent);

        $this->raise(new ProfileAgentAdded($this->id, $this->number, $agent->actorId()));
    }

    // ----------[ Relations ]----------

    /**
     * The agents that work by the profile.
     *
     * @return HasMany<AgentProfile, $this>
     */
    public function agents(): HasMany
    {
        return $this->hasMany(AgentProfile::class);
    }

    /**
     * The requests for addresses a user still has to decide, oldest first.
     *
     * @return HasMany<AddressRequest, $this>
     */
    public function waitingAddressRequests(): HasMany
    {
        return $this->hasMany(AddressRequest::class)->chaperone()->waiting()->oldestFirst();
    }

    /**
     * The text actor of the profile.
     *
     * @return BelongsTo<Models\Actor, $this>
     */
    public function textActor(): BelongsTo
    {
        return $this->belongsTo(Models\Actor::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the profile's agents do not get the piece of instructions with the key.
     */
    public function excludes(string $key): bool
    {
        return in_array($key, $this->excluded_instructions, true);
    }

    /**
     * Whether the actor decides what the profile may reach: an owner of the journal, or the user who made the profile
     * or whose agent made it.
     */
    public function isManagedBy(Actor $actor): bool
    {
        if (! new UserActorType()->includes($actor)) {
            return false;
        }

        return app(ActorUserReader::class)->manages($actor, $this->actor_id);
    }

    /**
     * Whether it is the profile the journal ships for a new chat.
     */
    public function isShippedDefault(): bool
    {
        return $this->shipped_key === self::DEFAULT_KEY;
    }

    /**
     * Whether the profile comes with the journal.
     */
    public function isShipped(): bool
    {
        return $this->shipped_key !== null;
    }

    /**
     * Whether the profile differs from how this version of the journal ships it.
     */
    public function differsFromShipped(CreateProfileData $data): bool
    {
        $shipped = clone $this;

        $shipped->fillFromData(UpdateProfileData::fromCreateProfileData($data));

        return $shipped->isDirty();
    }

    // ----------[ Getters ]----------

    /**
     * A new profile of the actor with this profile's values, named as its copy; the agents stay on this profile.
     */
    public function duplicate(Actor $actor): self
    {
        $this->assertOffered();

        $copyName = __('profiles.duplicate.name', ['name' => $this->name]);

        $data = CreateProfileData::new(
            mb_substr($copyName, 0, self::NAME_MAXIMUM),
            $this->driver,
            $this->model,
            $this->brief,
            $this->effort,
            access: $this->access,
            requirements: $this->asResource()->requirements,
            excludedInstructions: $this->excluded_instructions,
        );

        $copy = self::create($actor, $data);

        $copy->requestAddresses($actor, $data);

        return $copy;
    }

    /**
     * The profiles a user can choose.
     *
     * @return ModelQuery<static>
     */
    #[Override]
    public static function offeredQuery(): ModelQuery
    {
        return self::query()->offered();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'profiles.show', "#{$this->number} {$this->name}");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProfileResource
    {
        return ProfileResource::from($this);
    }

    /**
     * The head of the profile's page: its name and, added to it, its menu. Its brief is here for the words a comment
     * quotes; the page reads all it shows of the profile itself.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return RecordReaderData::titled($this->name)->withIcon(Icon::IdCard)->withMarkdownBody($this->brief);
    }

    /**
     * A profile as an item of the profiles list, with its number and name.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ProfileListItemData::from($this);
    }

    /**
     * The ids of the actors of the agents that work by the profile.
     *
     * @return list<string>
     */
    public function agentActorIds(): array
    {
        return $this->agents()->textsOf('actor_id');
    }

    /**
     * The profile's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return ProfileActionsData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to put an agent on a profile the journal uses itself by hand, as only its part of the journal does.
     */
    private function assertAgentsCanJoin(): void
    {
        if ($this->key->isDefined()) {
            throw ProfileRefused::addedToHidden();
        }
    }

    /**
     * Refuses anyone but a user to put a working agent on a profile that may reach or open addresses, so no agent gives
     * itself more than it has.
     */
    private function assertOpenedByUser(Actor $actor): void
    {
        if ($this->hasUserAccess() && ! new UserActorType()->includes($actor)) {
            throw ProfileRefused::movedByAgent($this->name);
        }
    }

    /**
     * Refuses an agent that works by a profile already: what it was told and may use came from that one, so it keeps it.
     *
     * @param  Option<self>  $current
     */
    private function assertAgentIsFree(Option $current = new None()): void
    {
        foreach ($current as $kept) {
            if ($kept->key->isDefined()) {
                throw ProfileRefused::agentOfHidden();
            }

            throw ProfileRefused::chosenOnce($kept->name);
        }
    }

    /**
     * Refuses to change or delete a profile the journal uses itself.
     */
    private function assertOffered(): void
    {
        if ($this->key->isDefined()) {
            throw ProfileRefused::hidden();
        }
    }

    /**
     * Refuses to change or delete a profile the journal ships, which the next update would bring back as it shipped it.
     */
    private function assertNotShipped(): void
    {
        if ($this->isShipped()) {
            throw ProfileRefused::shipped($this->name);
        }
    }

    /**
     * Refuses a shorter list of the addresses the profile had, as only a user closes one. A list with a new address in it
     * is a request for that one, and an empty list is the same as none.
     */
    private function assertAddressesKept(ProfileAccessData $before): void
    {
        $given = $this->access->addresses;

        if ($given === [] || ProfileAddressData::without($given, $before->addresses) !== []) {
            return;
        }

        $closed = ProfileAddressData::without($before->addresses, $given);

        if ($closed !== []) {
            throw ProfileRefused::addressesOfUser($this->name, ProfileAddressData::labelsOf($closed));
        }
    }

    /**
     * Refuses to let the agents of the profile open addresses when a user did not turn that on.
     */
    private function assertPermissionKept(ProfileAccessData $before): void
    {
        if ($this->access->canOpenAddresses && ! $before->canOpenAddresses) {
            throw ProfileRefused::addressPermissionOfUser($this->name);
        }
    }

    /**
     * Refuses to give the agents of the profile more or less of other parts of the journal than a user gave them. A change
     * that names none of it is no such change.
     */
    private function assertGrantsKept(ProfileAccessData $before): void
    {
        if ($this->access->namesOtherGrantsThan($before)) {
            throw ProfileRefused::grantsOfUser($this->name);
        }
    }

    /**
     * Refuses a model or an effort the driver does not have.
     */
    private function assertStarts(): void
    {
        $this->driver->models()->modelOf($this->model);

        $this->driver->models()->effortOf($this->effort);
    }

    // ----------[ Internals ]----------

    /**
     * Whether a user gave its agents something of their own: an address, opening addresses, or a grant such as a secret.
     */
    private function hasUserAccess(): bool
    {
        return $this->access->addresses !== []
            || $this->access->canOpenAddresses
            || array_filter($this->access->grants) !== [];
    }

    /**
     * The value a column takes: a blank image leaves the profile on the bare agent image; none for every
     * other value, which is taken as given.
     */
    private static function columnValueOf(mixed $value, string $property): mixed
    {
        if ($property === 'toolkitImageId') {
            return Option::fromValue($value);
        }

        return null;
    }

    /**
     * Keeps whether the agents of the profile open addresses as it was, for anyone but a user.
     */
    private function keepAddressPermission(Actor $actor, ProfileAccessData $before): void
    {
        if (new UserActorType()->includes($actor)) {
            return;
        }

        $this->assertPermissionKept($before);

        $this->access = $this->access->withAddressPermissionOf($before);
    }

    /**
     * Keeps what the agents may use of other parts of the journal as it was, for anyone but a user.
     */
    private function keepGrants(Actor $actor, ProfileAccessData $before): void
    {
        if (new UserActorType()->includes($actor)) {
            return;
        }

        $this->assertGrantsKept($before);

        $this->access = $this->access->withGrants($before->grants);
    }

    /**
     * Keeps the addresses as they were for anyone who may not open them.
     */
    private function keepAddresses(Actor $actor, ProfileAccessData $before): void
    {
        if (app(AddressPermission::class)->includes($actor)) {
            return;
        }

        $this->assertAddressesKept($before);

        $this->access = $this->access->withAddressesOf($before);
    }

    /**
     * Makes a request for the addresses; refused without a reason.
     *
     * @param  Actor  $actor
     * @param  list<ProfileAddressData>  $addresses
     * @param  Option<string>  $reason
     */
    private function createRequestOf(Actor $actor, array $addresses, Option $reason = new None()): void
    {
        $labels = ProfileAddressData::labelsOf($addresses);
        $given = $reason->getOrThrow(ProfileRefused::addressesWithoutReason($labels));

        AddressRequest::create($this, $actor, RequestAddressesData::new($addresses, $given));
    }

    /**
     * Saves the profile once its values are valid together, with the default effort of its driver when it has none.
     */
    private function saveWhenValid(): void
    {
        if (! $this->hasAttribute('effort')) {
            $this->effort = $this->driver->models()->defaultEffort()->key();
        }

        $this->validateChangedStart();
        $this->trackText();
        $this->save();
    }

    /**
     * Gives a changed driver its own first model and usual effort, unless the change names them.
     */
    private function startOnChangedDriver(UpdateProfileData $data): void
    {
        if (! $this->isDirty('driver')) {
            return;
        }

        if ($data->model instanceof Optional) {
            $this->model = $this->driver->models()->keys()[0];
        }

        if ($data->effort instanceof Optional) {
            $this->effort = $this->driver->models()->defaultEffort()->key();
        }
    }

    /**
     * Refuses a changed driver, model or effort the driver does not have; one it offered before stays valid until it
     * changes.
     */
    private function validateChangedStart(): void
    {
        if ($this->isDirty(['driver', 'model', 'effort'])) {
            $this->assertStarts();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function trackedText(): string
    {
        return $this->brief;
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the profiles to the main agent's.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forMainAgent(Builder $query): void
    {
        $query->where('is_main_agent', true);
    }

    /**
     * Keeps the profiles a user can choose, leaving out those the journal uses itself.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function offered(Builder $query): void
    {
        $query->whereNull('key');
    }

    /**
     * Limits the profiles to those whose agents start on the image.
     *
     * @param  Builder<self>  $query
     * @param  string  $imageId
     */
    #[Scope]
    protected function pickingImage(Builder $query, string $imageId): void
    {
        $query->where('toolkit_image_id', $imageId);
    }

    /**
     * Limits the profiles to those whose agents start on one of the images.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $imageIds
     */
    #[Scope]
    protected function pickingImages(Builder $query, array $imageIds): void
    {
        $query->whereIn('toolkit_image_id', $imageIds);
    }

    /**
     * Reads the requests for addresses that still wait along with each profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withWaitingAddresses(Builder $query): void
    {
        $query->with('waitingAddressRequests');
    }

    /**
     * Orders the profiles by name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderedByName(Builder $query): void
    {
        $query->orderBy('name')->orderBy('id');
    }

    /**
     * Keeps the profile the journal ships under the key.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function shippedAs(Builder $query, string $key): void
    {
        $query->where('shipped_key', $key);
    }

    /**
     * Keeps the profiles the journal ships under none of the keys.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function shippedOutside(Builder $query, array $keys): void
    {
        $query->whereNotNull('shipped_key')->whereNotIn('shipped_key', $keys);
    }

    /**
     * Keeps the profiles a part of the journal brings for its own agents.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function hidden(Builder $query): void
    {
        $query->whereNotNull('key');
    }

    /**
     * Gives the ids of the actors of their agents in place of the profiles, to stand inside another query.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function selectAgentActorIds(Builder $query): void
    {
        $query->join('agent_profiles', 'agent_profiles.profile_id', '=', 'profiles.id')
            ->select('agent_profiles.actor_id');
    }

    /**
     * Keeps the hidden profile of the key.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function hiddenAs(Builder $query, string $key): void
    {
        $query->where('key', $key);
    }

    /**
     * Puts the main agent's profile before every other profile, and those newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function mainAgentFirst(Builder $query): void
    {
        $query->orderByDesc('is_main_agent')->newestNumberFirst();
    }

    /**
     * Keeps the profile of the name.
     *
     * @param  Builder<self>  $query
     * @param  string  $name
     */
    #[Scope]
    protected function named(Builder $query, string $name): void
    {
        $query->where('name', $name);
    }

    /**
     * Keeps the profile the agent works by.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forAgent(Builder $query, string $actorId): void
    {
        $query->forAgents([$actorId]);
    }

    /**
     * Keeps the profiles these agents work by.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function forAgents(Builder $query, array $actorIds): void
    {
        $query->whereHas('agents', static fn (Builder $agents) => $agents->whereIn('actor_id', $actorIds));
    }
}
