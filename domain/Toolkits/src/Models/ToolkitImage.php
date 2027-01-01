<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Data\AgentProgramData;
use Domain\Toolkits\Data\CreateToolkitImageData;
use Domain\Toolkits\Data\ImageBuildFailureData;
use Domain\Toolkits\Data\ImageBuildWaitData;
use Domain\Toolkits\Data\ProgramWaitData;
use Domain\Toolkits\Data\ToolkitImageActionsData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Data\UpdateToolkitImageData;
use Domain\Toolkits\Dto\AgentLimit;
use Domain\Toolkits\Dto\ImageBuildOutcome;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Events\AgentProgramAnswered;
use Domain\Toolkits\Events\ToolkitBuildEvent;
use Domain\Toolkits\Events\ToolkitImageBuildEnded;
use Domain\Toolkits\Events\ToolkitImageCreated;
use Domain\Toolkits\Events\ToolkitImageDeleted;
use Domain\Toolkits\Events\ToolkitImageEvent;
use Domain\Toolkits\Events\ToolkitImageUpdated;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\Concerns\Api\ToolkitImageRelationApi;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * An image: a named set of toolkits agents start on. Its toolkits change at once and build only when Build is pressed;
 * agents keep the toolkits of its last good build while a newer one builds or after one fails.
 *
 * @implements ApiRecordProvider<ToolkitImageResource>
 *
 * @property string $id
 * @property string $name
 * @property list<string> $toolkits
 * @property ImageStatus $status
 * @property int $version
 * @property list<string> $build_pins
 * @property ClearableOption<string> $build_digest
 * @property list<string> $live_pins
 * @property list<string> $live_keys
 * @property ClearableOption<string> $live_digest
 * @property ClearableOption<string> $built_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $test_digest
 * @property ClearableOption<string> $test_toolkit
 * @property ClearableOption<string> $actor_id
 * @property ClearableOption<string> $program_actor_id
 * @property ClearableOption<string> $program_key
 * @property ClearableOption<string> $program_driver
 * @property ClearableOption<string> $program_allowed_by
 * @property bool $is_program_awaited
 * @property DataCollection<int, ImageBuildWaitData> $build_waits
 * @property-read Collection<int, ToolkitImageChoice> $choices
 * @property-read int|null $choices_count
 * @property bool $is_chosen_lately
 *
 * @method static \App\Engine\Domains\ModelQuery<static> awaitingProgramFor(string $agentActorId)
 * @method static \App\Engine\Domains\ModelQuery<static> awaitingProgramOn(string $driver)
 * @method static \App\Engine\Domains\ModelQuery<static> awaitingSelection(string $selectionDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> builtFrom(string $selectionDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> chosenFor(string $agentActorId)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> live()
 * @method static \App\Engine\Domains\ModelQuery<static> madeFor(string $agentActorId, string $program)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFrom(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> orderedByName()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> usingAnyKey(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> usingKey(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> withBuildWaits(string $selectionDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> withChosenSince(\Carbon\CarbonImmutable $moment)
 * @method static \App\Engine\Domains\ModelQuery<static> withStatus(\Domain\Toolkits\Enums\ImageStatus $status)
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_images')]
#[ReloadSignal(ToolkitImageEvent::class, ToolkitBuildEvent::class)]
final class ToolkitImage extends RootModel implements ActionableRecord, ApiRecordProvider, ListedRecord
{
    use BelongsToOneActor;
    use MatchesWords;
    use ToolkitImageRelationApi;

    /**
     * The column a search of images by words looks in.
     */
    protected const string WORDS_COLUMN = 'name';

    /**
     * What the name of every build of an image starts with.
     */
    private const string BUILD_NAME_PREFIX = 'journal-toolkit-image:';

    /**
     * The most characters of a name made here, which leaves room for the number of a second one.
     */
    private const int NAME_LIMIT = 110;

    /**
     * The most names looked at for a free one.
     */
    private const int LOOKED_NAME_LIMIT = 200;

    protected $hidden = ['actor_id', 'is_chosen_lately', 'build_waits'];

    /**
     * @var array<string, ImageStatus|bool|int|string>
     */
    protected $attributes = [
        'toolkits' => '[]',
        'status' => ImageStatus::NotBuilt,
        'version' => 0,
        'build_pins' => '[]',
        'build_waits' => '[]',
        'live_pins' => '[]',
        'live_keys' => '[]',
        'is_program_awaited' => false,
    ];

    /**
     * @column actor_id \App\Engine\Options\ClearableOption<string>
     * @column toolkits list<string>
     * @column status \Domain\Toolkits\Enums\ImageStatus
     * @column build_pins list<string>
     * @column build_digest \App\Engine\Options\ClearableOption<string>
     * @column live_pins list<string>
     * @column live_keys list<string>
     * @column live_digest \App\Engine\Options\ClearableOption<string>
     * @column built_at \App\Engine\Options\ClearableOption<string>
     * @column test_digest \App\Engine\Options\ClearableOption<string>
     * @column test_toolkit \App\Engine\Options\ClearableOption<string>
     * @column program_actor_id \App\Engine\Options\ClearableOption<string>
     * @column program_key \App\Engine\Options\ClearableOption<string>
     * @column program_driver \App\Engine\Options\ClearableOption<string>
     * @column program_allowed_by \App\Engine\Options\ClearableOption<string>
     * @column is_chosen_lately bool
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'actor_id' => ClearableOption::class,
            'toolkits' => 'array',
            'status' => ImageStatus::class,
            'version' => 'integer',
            'build_pins' => 'array',
            'build_waits' => DataCollection::asCast(ImageBuildWaitData::class),
            'build_digest' => ClearableOption::class,
            'live_pins' => 'array',
            'live_keys' => 'array',
            'live_digest' => ClearableOption::class,
            'built_at' => ClearableOption::class,
            'test_digest' => ClearableOption::class,
            'test_toolkit' => ClearableOption::class,
            'program_actor_id' => ClearableOption::class,
            'program_key' => ClearableOption::class,
            'program_driver' => ClearableOption::class,
            'program_allowed_by' => ClearableOption::class,
            'is_program_awaited' => 'boolean',
            'is_chosen_lately' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The image, not built yet.
     */
    public static function create(Actor $actor, CreateToolkitImageData $data): self
    {
        $image = new self();

        $image->setActor($actor);

        $image->fillFromData($data);

        // Each image made with the button starts under the same words, so a later one is numbered.
        if ($image->name === __('toolkits.images_page.new_name')) {
            $image->name = self::freeNameFrom($image->name);
        }

        $image->save();

        $image->raise(new ToolkitImageCreated($image->id));

        return $image;
    }

    /**
     * The image made to give the agent the program, without toolkits yet. It belongs to nobody, so only users change
     * it: an agent that could would add to what a user allowed.
     */
    public static function createForProgram(Actor $agent, string $name, ToolkitEntry $program): self
    {
        $image = new self();

        $image->program_key = $program->key;
        $image->program_actor_id = $agent->actorId();
        $image->name = self::freeNameFrom(Str::take("{$name} + {$program->name}", self::NAME_LIMIT));

        $image->save();

        $image->raise(new ToolkitImageCreated($image->id));

        return $image;
    }

    /**
     * The name itself while no image has it, else the name with the first number none has.
     */
    private static function freeNameFrom(string $name): string
    {
        $taken = self::query()->namedFrom($name)->limit(self::LOOKED_NAME_LIMIT)->pluck('name');
        $free = $name;

        for ($number = 2; $taken->contains($free); $number++) {
            $free = "{$name} {$number}";
        }

        return $free;
    }

    // ----------[ Mutations ]----------

    /**
     * Renames the image or changes its toolkits, which build only when Build is pressed.
     */
    public function updateWith(UpdateToolkitImageData $data, AgentLimit $limit = new AgentLimit()): void
    {
        $before = $this->toolkits;

        $this->fillFromData($data);
        $this->assertWithin($limit, $before, $this->toolkits);

        $this->changed();
    }

    /**
     * Puts the toolkit last among the image's toolkits, to build when Build is pressed; one it holds stays in its place.
     */
    public function addToolkit(ToolkitEntry $toolkit): void
    {
        $this->toolkits = $this->toolkitsWith($toolkit);

        $this->changed();
    }

    /**
     * Puts a tool a user wrote among the image's toolkits; an agent's lines wait for a user instead.
     *
     * @param  Actor  $actor
     * @param  ToolkitEntry  $toolkit
     * @return void
     *
     * @throws ToolkitRefused
     */
    public function addWrittenTool(Actor $actor, ToolkitEntry $toolkit): void
    {
        $this->assertWrittenByUser($actor);

        $this->addToolkit($toolkit);
    }

    /**
     * Deletes the image when the limit allows taking every toolkit out.
     *
     * @param  AgentLimit  $limit
     * @return void
     *
     * @throws ToolkitRefused
     */
    public function remove(AgentLimit $limit): void
    {
        $this->assertWithin($limit, $this->toolkits, []);

        $this->delete();
    }

    /**
     * Gives the image made for a program its toolkits, and waits for how its build ends.
     */
    public function awaitProgram(ProgramWaitData $data): void
    {
        $this->toolkits = $data->toolkits;
        $this->program_driver = $data->driver;
        $this->program_allowed_by = $data->allowedByActorId;
        $this->is_program_awaited = true;

        $this->changed();
    }

    /**
     * Ends the wait for the program and says whether the agent has it, or why not.
     *
     * @param  Option<string>  $failure
     */
    public function answerProgram(Option $failure = new None()): void
    {
        $this->is_program_awaited = false;

        $this->changed();

        foreach ($this->program_actor_id as $agentActorId) {
            foreach ($this->program_key as $program) {
                foreach ($this->program_allowed_by as $allowedByActorId) {
                    $this->raise(new AgentProgramAnswered($agentActorId, $program, $allowedByActorId, $failure));
                }
            }
        }
    }

    /**
     * Raises that the agent, which starts on this image, has the program already.
     */
    public function sayProgramHeld(AgentProgramData $data): void
    {
        $this->raise(new AgentProgramAnswered($data->agentActorId, $data->program, $data->allowedByActorId));
    }

    /**
     * Starts a test of the toolkit: the build of the manifest, the image's toolkits with it, which never becomes what
     * the image's agents start on. Only a user tries out lines.
     *
     * @param  Actor  $actor
     * @param  ToolkitManifestData  $manifest
     * @param  ToolkitEntry  $toolkit
     * @return void
     *
     * @throws ToolkitRefused
     */
    public function startTest(Actor $actor, ToolkitManifestData $manifest, ToolkitEntry $toolkit): void
    {
        $this->assertWrittenByUser($actor);

        $this->test_digest = $manifest->digest;
        $this->test_toolkit = $toolkit->key;

        $this->changed();
    }

    /**
     * Starts the build of the image's toolkits as the manifest freezes them; refused for an image without toolkits.
     *
     * @param  ToolkitManifestData  $manifest
     *
     * @throws ToolkitRefused
     */
    public function startBuild(ToolkitManifestData $manifest): void
    {
        $this->assertBuildable();

        $this->build_pins = $manifest->pins();
        $this->build_digest = $manifest->digest;
        $this->status = ImageStatus::Building;

        $this->changed();
    }

    /**
     * Keeps one waiting request per agent and selection.
     */
    public function awaitBuild(ImageBuildWaitData $request): void
    {
        if ($request->providers === [] || $this->hasBuildWait($request->actorId, $request->selectionDigest)) {
            return;
        }

        $waits = [...$this->build_waits->items(), $request];

        $this->build_waits = DataCollection::of(ImageBuildWaitData::class, $waits);

        $this->save();
    }

    /**
     * Records the provider's outcome and notifies each agent whose last build ended.
     */
    public function finishBuildWaits(ImageBuildOutcome $outcome): void
    {
        if ($outcome->actorIds === []) {
            return;
        }

        $pending = [];
        $ended = [];
        $waits = $this->build_waits->items();

        foreach ($waits as $wait) {
            if ($wait->matches($outcome)) {
                $wait = $wait->after($outcome);
            }

            if ($wait->providers === []) {
                $ended[] = $wait;
            } else {
                $pending[] = $wait;
            }
        }

        if ($pending === $waits) {
            return;
        }

        $this->build_waits = DataCollection::of(ImageBuildWaitData::class, $pending);

        $this->save();

        $outcomes = collect($ended)->groupBy(self::buildOutcomeOf(...));

        foreach ($outcomes as $waits) {
            $actorIds = $waits->map(static fn (ImageBuildWaitData $wait): string => $wait->actorId)->values()->all();
            $failure = $waits->firstOrFail()->failure;

            $this->raise(new ToolkitImageBuildEnded($this->id, $this->name, $actorIds, $failure));
        }
    }

    /**
     * Ends the wait for a provider whose target could not be prepared.
     */
    public function failBuildWaits(ImageBuildFailureData $failure, string $selectionDigest): void
    {
        $actorIds = $this->actorsAwaitingBuild($selectionDigest, $failure->provider);
        $failed = Option::fromValue($failure);
        $outcome = new ImageBuildOutcome($selectionDigest, $failure->provider, $actorIds, $failed);

        $this->finishBuildWaits($outcome);
    }

    /**
     * Says a new build is needed of a ready image, one whose toolkits could not be built on a driver's new image; an image
     * that is not ready stays as it is.
     */
    public function markOutdated(): void
    {
        if ($this->status->isNot(ImageStatus::Ready)) {
            return;
        }

        $this->build_pins = $this->live_pins;

        foreach ($this->live_digest as $digest) {
            $this->build_digest = $digest;
        }

        $this->status = ImageStatus::Failed;

        $this->changed();
    }

    /**
     * Takes the end of the build of its selection, with what that build reaches.
     */
    public function takeOutcomeOf(ToolkitBuild $build): void
    {
        $this->takeBuildOutcome($build->status, $build->manifest->keys());
    }

    /**
     * Takes the end of a build of the selection the image waits for: a usable one becomes what agents start on, a
     * failed or interrupted one leaves the last good build in use; one that has not ended changes nothing.
     *
     * @param  BuildStatus  $outcome
     * @param  list<string>  $keys  every key the built manifest reaches
     */
    public function takeBuildOutcome(BuildStatus $outcome, array $keys): void
    {
        if ($outcome->isUsable()) {
            $this->live_pins = $this->build_pins;
            $this->live_keys = $keys;
            $this->live_digest = $this->build_digest;
            $this->built_at = now();
            $this->status = ImageStatus::Ready;

            $this->changed();
        }

        if ($outcome->isProblem()) {
            $this->status = ImageStatus::Failed;

            $this->changed();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new ToolkitImageDeleted($this->id));

        return $deleted;
    }

    /**
     * Has the agent start on the image; refused while the image has no good build.
     *
     * @param  Actor  $agent
     *
     * @throws ToolkitRefused
     */
    public function chooseFor(Actor $agent): void
    {
        $this->assertLive();

        $this->createChoice($agent);
    }

    /**
     * Lets the agent start on its profile's image again.
     */
    public function forgetChoiceOf(Actor $agent): void
    {
        $this->choices()->forActor($agent)->delete();
    }

    // ----------[ Relations ]----------

    /**
     * The agents started on the image in place of their profile's.
     *
     * @return HasMany<ToolkitImageChoice, $this>
     */
    public function choices(): HasMany
    {
        return $this->hasMany(ToolkitImageChoice::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the image's toolkits differ from those of its last Build, in whatever order it names them.
     */
    public function isChanged(): bool
    {
        $chosen = Arr::sort($this->toolkits);
        $built = Arr::sort($this->builtKeys());

        return array_values($chosen) !== array_values($built);
    }

    /**
     * Whether agents of the image start on a build of its toolkits rather than on the bare agent image.
     */
    public function isLive(): bool
    {
        return $this->live_digest->isDefined();
    }

    /**
     * Whether the agent is waiting for this selection's builds.
     */
    public function hasBuildWait(string $actorId, string $selectionDigest): bool
    {
        return array_any(
            $this->build_waits->items(),
            static fn (ImageBuildWaitData $wait): bool => $wait->actorId === $actorId
                && $wait->selectionDigest === $selectionDigest,
        );
    }

    /**
     * The agents still waiting for a provider's build of this selection.
     *
     * @param  string  $selectionDigest
     * @param  string  $provider
     * @return list<string>
     */
    public function actorsAwaitingBuild(string $selectionDigest, string $provider): array
    {
        $actors = [];

        foreach ($this->build_waits as $wait) {
            if ($wait->awaits($selectionDigest, $provider)) {
                $actors[] = $wait->actorId;
            }
        }

        return $actors;
    }

    /**
     * Whether agents of the image start on the program, itself or through a kit.
     */
    public function offers(string $program): bool
    {
        return $this->isLive() && in_array($program, $this->live_keys, true);
    }

    // ----------[ Getters ]----------

    /**
     * The toolkits an agent of the image has: those of its last good build, else those it names.
     *
     * @return list<string>
     */
    public function heldToolkits(): array
    {
        if (! $this->isLive()) {
            return $this->toolkits;
        }

        return array_map(static fn (string $pin): string => explode('@', $pin)[0], $this->live_pins);
    }

    /**
     * When it was built, in words.
     */
    public function builtLine(): string
    {
        return $this->built_at
            ->map(static fn (string $at): string => __('toolkits.images_page.built', [
                'when' => Carbon::parse($at)->diffForHumans(),
            ]))
            ->getOrElse(__('toolkits.images_page.not_built'));
    }

    /**
     * What the image's builds on the driver are called among the built images.
     */
    public function buildNameOn(string $provider): string
    {
        return self::BUILD_NAME_PREFIX."{$this->id}:{$provider}";
    }

    /**
     * The id of the image a build name was made for; none for a name of anything else.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public static function idInBuildName(string $name): Option
    {
        $isOfImage = str_starts_with($name, self::BUILD_NAME_PREFIX);
        $id = Str::before(Str::after($name, self::BUILD_NAME_PREFIX), ':');

        return Option::when($isOfImage, $id);
    }

    /**
     * The keys of the toolkits of the last Build, in its order.
     *
     * @return list<string>
     */
    public function builtKeys(): array
    {
        return array_map(static fn (string $pin): string => explode('@', $pin)[0], $this->build_pins);
    }

    /**
     * The newest build of the image's last Build that failed or stopped, while the image says it failed.
     *
     * @return Option<ToolkitBuild>
     */
    public function failedBuild(): Option
    {
        if ($this->status->isNot(ImageStatus::Failed)) {
            return new None();
        }

        return $this->build_digest->flatMap(self::problemBuildOf(...));
    }

    /**
     * The failed build of each of the images that failed, by the id of the image, with its attempts and its checks.
     *
     * @param  Collection<int, self>  $images
     * @return array<string, ToolkitBuild>
     */
    public static function failedBuildsOf(Collection $images): array
    {
        $digests = [];

        foreach ($images as $image) {
            if ($image->status->isNot(ImageStatus::Failed)) {
                continue;
            }

            foreach ($image->build_digest as $digest) {
                $digests[$image->id] = $digest;
            }
        }

        if ($digests === []) {
            return [];
        }

        $builds = ToolkitBuild::query()
            ->forSelections(array_values(array_unique($digests)))
            ->problems()
            ->newestOfEachSelection()
            ->with(['attempts', 'probes'])
            ->get()
            ->keyBy('selection_digest');

        $failed = [];

        foreach ($digests as $imageId => $digest) {
            foreach (Option::fromValue($builds->get($digest)) as $build) {
                $failed[$imageId] = $build;
            }
        }

        return $failed;
    }

    /**
     * The keys of the image's toolkits with the toolkit last, or in its place when the image holds it.
     *
     * @param  ToolkitEntry  $toolkit
     * @return list<string>
     */
    public function toolkitsWith(ToolkitEntry $toolkit): array
    {
        $keys = [...$this->toolkits, $toolkit->key];

        return array_values(array_unique($keys));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        $count = count($this->toolkits);
        $line = trans_choice('toolkits.images_page.line', $count, ['state' => $this->status->label()]);

        return ListPageItemData::from([
            'key' => $this->id,
            'label' => $this->name,
            'line' => $line,
            'icon' => Icon::Layers,
            'href' => route('toolkits.images.show', $this->id),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return ToolkitImageActionsData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitImageResource
    {
        return ToolkitImageResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of the toolkits the limit does not allow.
     *
     * @param  AgentLimit  $limit
     * @param  list<string>  $before
     * @param  list<string>  $after
     * @return void
     *
     * @throws ToolkitRefused
     */
    private function assertWithin(AgentLimit $limit, array $before, array $after): void
    {
        if (! $limit->allows($before, $after)) {
            throw ToolkitRefused::inUseByAgents();
        }
    }

    /**
     * Refuses lines of anyone but a user.
     *
     * @param  Actor  $actor
     *
     * @throws ToolkitRefused
     */
    private function assertWrittenByUser(Actor $actor): void
    {
        if (! new UserActorType()->includes($actor)) {
            throw ToolkitRefused::needsApproval();
        }
    }

    /**
     * Refuses a build of an image without toolkits.
     *
     * @throws ToolkitRefused
     */
    private function assertBuildable(): void
    {
        if ($this->toolkits === []) {
            throw ToolkitRefused::emptyImage();
        }
    }

    /**
     * Refuses an image no build of which was good yet.
     *
     * @throws ToolkitRefused
     */
    private function assertLive(): void
    {
        if (! $this->isLive()) {
            throw ToolkitRefused::imageNotBuilt($this->name);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Saves the change a version further, and says so.
     */
    private function changed(): void
    {
        $this->version++;

        $this->save();

        $this->raise(new ToolkitImageUpdated($this->id, $this->version, $this->status));
    }

    /**
     * The common outcome of the requests that can share one notice.
     */
    private static function buildOutcomeOf(ImageBuildWaitData $wait): string
    {
        foreach ($wait->failure as $failure) {
            return "{$failure->provider}:{$failure->reason}";
        }

        return 'ready';
    }

    /**
     * The newest build of the selection that failed or stopped.
     *
     * @param  string  $digest
     * @return Option<ToolkitBuild>
     */
    private static function problemBuildOf(string $digest): Option
    {
        return ToolkitBuild::query()->forSelection($digest)->problems()->newestFirst()->option();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the image made to give the agent the program.
     *
     * @param  Builder<self>  $query
     * @param  string  $agentActorId
     * @param  string  $program
     */
    #[Scope]
    protected function madeFor(Builder $query, string $agentActorId, string $program): void
    {
        $query->where('program_actor_id', $agentActorId)->where('program_key', $program);
    }

    /**
     * Keeps the images whose program the agent still waits for.
     *
     * @param  Builder<self>  $query
     * @param  string  $agentActorId
     */
    #[Scope]
    protected function awaitingProgramFor(Builder $query, string $agentActorId): void
    {
        $query->where('program_actor_id', $agentActorId)->where('is_program_awaited', true);
    }

    /**
     * Keeps the images that build a program for an agent on the driver.
     *
     * @param  Builder<self>  $query
     * @param  string  $driver
     */
    #[Scope]
    protected function awaitingProgramOn(Builder $query, string $driver): void
    {
        $query->where('program_driver', $driver)
            ->where('is_program_awaited', true)
            ->where('status', ImageStatus::Building);
    }

    /**
     * Limits the images to those whose last Build is of the selection and has not become ready yet.
     *
     * @param  Builder<self>  $query
     * @param  string  $selectionDigest
     */
    #[Scope]
    protected function awaitingSelection(Builder $query, string $selectionDigest): void
    {
        $waiting = [ImageStatus::Building, ImageStatus::Failed];

        $query->where('build_digest', $selectionDigest)->whereIn('status', $waiting);
    }

    /**
     * Limits images to those with a request still waiting for this selection.
     *
     * @param  Builder<self>  $query
     * @param  string  $selectionDigest
     */
    #[Scope]
    protected function withBuildWaits(Builder $query, string $selectionDigest): void
    {
        $query->whereJsonContains('build_waits', [['selectionDigest' => $selectionDigest]]);
    }

    /**
     * Limits the images to those whose last Build or last good build is of the selection.
     *
     * @param  Builder<self>  $query
     * @param  string  $selectionDigest
     */
    #[Scope]
    protected function builtFrom(Builder $query, string $selectionDigest): void
    {
        $query->where(static function (Builder $built) use ($selectionDigest): void {
            $built->where('build_digest', $selectionDigest)->orWhere('live_digest', $selectionDigest);
        });
    }

    /**
     * Limits the images to those that hold the key among their toolkits or in their last good build.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function usingKey(Builder $query, string $key): void
    {
        $query->where(static function (Builder $users) use ($key): void {
            $users->whereJsonContains('toolkits', $key)->orWhereJsonContains('live_keys', $key);
        });
    }

    /**
     * Limits the images to those that hold any of the keys among their toolkits or in their last good build.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function usingAnyKey(Builder $query, array $keys): void
    {
        $query->where(static function (Builder $users) use ($keys): void {
            foreach ($keys as $key) {
                $users->orWhereJsonContains('toolkits', $key)->orWhereJsonContains('live_keys', $key);
            }
        });
    }

    /**
     * Limits the images to the one the agent was started on in place of its profile's.
     *
     * @param  Builder<self>  $query
     * @param  string  $agentActorId
     */
    #[Scope]
    protected function chosenFor(Builder $query, string $agentActorId): void
    {
        $query->whereHas(
            'choices',
            static fn (Builder $choices): Builder => $choices->where('actor_id', $agentActorId),
        );
    }

    /**
     * Gives each image with whether an agent was started on it at or after the moment.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $moment
     */
    #[Scope]
    protected function withChosenSince(Builder $query, CarbonImmutable $moment): void
    {
        $query->withExists([
            'choices as is_chosen_lately' => static fn (Builder $choices): Builder => $choices
                ->where('updated_at', '>=', $moment),
        ]);
    }

    /**
     * Limits the images to those with a good build agents start on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->whereNotNull('live_digest');
    }

    /**
     * Limits the images to those of the status.
     *
     * @param  Builder<self>  $query
     * @param  ImageStatus  $status
     */
    #[Scope]
    protected function withStatus(Builder $query, ImageStatus $status): void
    {
        $query->where('status', $status);
    }

    /**
     * Orders the images by name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderedByName(Builder $query): void
    {
        $query->orderByRaw('lower(name)')->orderBy('id');
    }

    /**
     * The images whose name starts with the words.
     *
     * @param  Builder<self>  $query
     * @param  string  $words
     */
    #[Scope]
    protected function namedFrom(Builder $query, string $words): void
    {
        $query->where('name', 'like', "{$words}%");
    }
}
