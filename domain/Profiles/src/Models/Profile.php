<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileActionsData;
use Domain\Profiles\Data\ProfileListItemData;
use Domain\Profiles\Data\ProfileReaderData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Events\ProfileAgentAdded;
use Domain\Profiles\Events\ProfileCreated;
use Domain\Profiles\Events\ProfileDeleted;
use Domain\Profiles\Events\ProfileUpdated;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\Concerns\Api\ProfileRelationApi;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Optional;

/**
 * The settings an agent starts with: which program, model and effort it runs on, and the brief it starts from. The root of the Profiles domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property string $program
 * @property string $model
 * @property string $effort
 * @property string $brief
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_main_agent
 * @property ProfileAccessData $access
 * @property DataCollection<int, ProfileRequirementData> $requirements
 * @property Option<string> $key
 * @property-read Collection<int, AgentProfile> $agents
 * @property-read int|null $agents_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> hiddenAs(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> mainAgentFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofAgent(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> offered()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('profiles')]
final class Profile extends RootModel implements ActionableRecord, ListedRecord, ReadableRecord
{
    use MatchesWords;
    use ProfileRelationApi;

    /**
     * The name of the profile the journal ships as the default, chosen first on the New chat page.
     */
    public const string DEFAULT_NAME = 'Coordinator';

    protected const string WORDS_COLUMN = 'name';

    private const int NAME_MAX_LENGTH = 120;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_main_agent' => false,
        'access' => '{}',
        'requirements' => '[]',
    ];

    /**
     * @column access ProfileAccessData
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'key' => OptionCast::class,
            'is_main_agent' => 'boolean',
            'access' => ProfileAccessData::class,
            'requirements' => DataCollection::class.':'.ProfileRequirementData::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new profile with the next profile number.
     */
    public static function create(Actor $actor, CreateProfileData $data): self
    {
        $profile = new self();
        $profile->actor_id = $actor->getKey();
        $profile->number = NumberAllocator::of(self::class)->next();
        $profile->name = self::validNameOf($data->name);
        $profile->fillStart($data);
        $profile->brief = $data->brief;
        $profile->is_main_agent = $data->isMainAgent;
        $profile->fillAccess($data->access);
        $profile->fillRequirements($data->requirements);
        $profile->save();
        $profile->raise(new ProfileCreated($profile->id, $profile->number));

        return $profile;
    }

    /**
     * A new profile the journal uses itself, found by its key.
     */
    public static function createHidden(Actor $actor, string $key, CreateProfileData $data): self
    {
        $profile = self::create($actor, $data);
        $profile->key = new Some($key);
        $profile->save();

        return $profile;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the profile by the given values and raises its update event.
     */
    public function updateWith(UpdateProfileData $data): void
    {
        $this->assertOffered();
        $this->fillWith($data);
    }

    /**
     * Gives the hidden profile the values its part of the journal brings.
     */
    public function updateHidden(CreateProfileData $data): void
    {
        $this->fillWith(UpdateProfileData::from($data));
    }

    #[Override]
    public function delete(): bool
    {
        $this->assertOffered();

        $deleted = (bool) parent::delete();
        $this->raise(new ProfileDeleted($this->id, $this->number));

        return $deleted;
    }

    /**
     * Puts the agent on the profile.
     */
    public function addAgent(Actor $agent): void
    {
        $this->createAgent($agent);
        $this->raise(new ProfileAgentAdded($this->id, $this->number, $agent->getKey()));
    }

    /**
     * Takes the agent off the profile.
     */
    public function removeAgent(Actor $agent): void
    {
        $this->agents()->ofActor($agent)->delete();
    }

    // ----------[ Getters ]----------

    #[Override]
    public function asResource(): ProfileResource
    {
        return ProfileResource::from($this);
    }

    /**
     * The profile with its program, its model and its brief.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return ProfileReaderData::from($this);
    }

    /**
     * A profile as an item of the profiles list, with its number and name.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ProfileListItemData::from($this);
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

    // ----------[ Asserts ]----------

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
     * Refuses a program the journal does not run, and a model or an effort the program does not have.
     */
    private function assertStarts(): void
    {
        $providers = self::providers();

        if (! in_array($this->program, $providers->keys(), true)) {
            throw ProfileRefused::programUnknown($this->program);
        }

        $provider = $providers->of($this->program);
        $provider->modelOf($this->model);
        $provider->effortOf($this->effort);
    }

    /**
     * Refuses a name that is empty or too long.
     */
    private static function assertValidName(string $value): void
    {
        RequiredText::assertFits($value, self::NAME_MAX_LENGTH, ProfileRefused::invalidName(...));
    }

    /**
     * Refuses a folder that starts at the root of the machine or steps out of the project.
     */
    private static function assertFoldersInProject(ProfileAccessData $access): void
    {
        foreach ($access->folders as $folder) {
            $isOutside = str_starts_with($folder, '/') || in_array('..', explode('/', $folder), true);

            if ($isOutside) {
                throw ProfileRefused::folderOutsideProject($folder);
            }
        }
    }

    /**
     * Refuses two requirements of one name.
     *
     * @param  list<ProfileRequirementData>  $requirements
     */
    private static function assertNamedApart(array $requirements): void
    {
        $names = array_column($requirements, 'name');
        $repeated = array_diff_assoc($names, array_unique($names));

        foreach ($repeated as $name) {
            throw ProfileRefused::requirementNameTaken($name);
        }
    }

    /**
     * Refuses a requirement whose line holds more or less than one command, as the journal follows each command by itself.
     *
     * @param  list<ProfileRequirementData>  $requirements
     */
    private static function assertSingleCommands(array $requirements): void
    {
        $reader = Container::getInstance()->make(ShellLineReader::class);

        foreach ($requirements as $requirement) {
            if (! $reader->isSingleCommand($requirement->command)) {
                throw ProfileRefused::requirementNotOneCommand($requirement->command);
            }
        }
    }

    // ----------[ Internals ]----------

    /**
     * The account providers, with the models and efforts of their programs.
     */
    private static function providers(): AccountProviderRegistry
    {
        return Container::getInstance()->make(AccountProviderRegistry::class);
    }

    /**
     * Takes what an agent starts with; what is left out stays, and a new profile without an effort takes the first of its
     * program. A choice the program offered before stays valid until it changes.
     */
    private function fillStart(CreateProfileData|UpdateProfileData $data): void
    {
        $chosen = [
            'program' => $data->program,
            'model' => $data->model,
            'effort' => $data->effort,
        ];

        $given = array_filter($chosen, static fn (string|Optional $value): bool => is_string($value));
        $this->forceFill($given);
        $isEffortMissing = $data->effort instanceof Optional && ! $this->exists;

        if ($isEffortMissing) {
            $this->effort = $this->firstEffort();
        }

        if ($this->isDirty(['program', 'model', 'effort'])) {
            $this->assertStarts();
        }
    }

    /**
     * The effort the program starts with; empty for a program the journal does not run, which is refused after.
     */
    private function firstEffort(): string
    {
        $providers = self::providers();

        if (! in_array($this->program, $providers->keys(), true)) {
            return '';
        }

        return $providers->of($this->program)->effortKeys()[0];
    }

    /**
     * Takes the requirements; those left out stay as they are.
     *
     * @param  list<ProfileRequirementData>|Optional  $requirements
     */
    private function fillRequirements(array|Optional $requirements): void
    {
        if ($requirements instanceof Optional) {
            return;
        }

        self::assertNamedApart($requirements);
        self::assertSingleCommands($requirements);
        $this->requirements = ProfileRequirementData::collect($requirements, DataCollection::class);
    }

    /**
     * Changes the profile by the given values and raises its update event.
     */
    private function fillWith(UpdateProfileData $data): void
    {
        if (! $data->name instanceof Optional) {
            $this->name = self::validNameOf($data->name);
        }

        $this->fillStart($data);

        if (! $data->brief instanceof Optional) {
            $this->brief = $data->brief;
        }

        $this->fillAccess($data->access);
        $this->fillRequirements($data->requirements);
        $this->save();
        $this->raise(new ProfileUpdated($this->id, $this->number));
    }

    /**
     * The name without the blanks around it, refused when it is empty or too long.
     */
    private static function validNameOf(string $name): string
    {
        $label = trim($name);
        self::assertValidName($label);

        return $label;
    }

    /**
     * Takes the access, its folders written one way; one left out stays as it is.
     */
    private function fillAccess(ProfileAccessData|Optional $access): void
    {
        if ($access instanceof Optional) {
            return;
        }

        self::assertFoldersInProject($access);
        $this->access = $access->withPlainFolders();
    }

    /**
     * Orders the profiles by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    // ----------[ Scopes ]----------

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
     * Keeps the hidden profile of the key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function hiddenAs(Builder $query, string $key): void
    {
        $query->where('key', $key);
    }

    /**
     * Puts the coordinator, the main agent's profile, before every other profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function mainAgentFirst(Builder $query): void
    {
        $query->orderByDesc('is_main_agent');
    }

    /**
     * Keeps the profile of the name.
     *
     * @param  Builder<self>  $query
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
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $actorId): void
    {
        $query->whereHas('agents', static fn (Builder $agents) => $agents->where('actor_id', $actorId));
    }

    /**
     * The profile's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return ProfileActionsData::from($this);
    }
}
