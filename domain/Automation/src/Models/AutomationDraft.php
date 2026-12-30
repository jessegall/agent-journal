<?php

declare(strict_types=1);

namespace Domain\Automation\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Automation\Events\AutomationDraftChanged;
use Domain\Automation\Events\AutomationDraftCreated;
use Domain\Automation\Events\AutomationDraftDeleted;
use Domain\Automation\Events\AutomationDraftEvent;
use Domain\Automation\Events\AutomationDraftsDeleted;
use Domain\Automation\Events\AutomationDraftsEvent;
use Domain\Automation\Events\AutomationDraftTried;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Resources\AutomationDraftResource;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\EditorAccess;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * An automation that is not finished: it holds only what is known so far, saves every change and never runs by itself. It
 * has no number until it is turned on.
 *
 * @implements ApiRecordProvider<AutomationDraftResource>
 *
 * @property string $id
 * @property string $actor_id
 * @property string $place
 * @property array<string, mixed> $fields
 * @property ClearableOption<string> $agent_actor_id
 * @property ClearableOption<string> $set_from
 * @property ClearableOption<string> $automation_id
 * @property ClearableOption<string> $request_key
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $editor_actor_id
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> in(\App\Engine\Records\RecordReference $place)
 * @method static \App\Engine\Domains\ModelQuery<static> inAnyOf(list<string> $places)
 * @method static \App\Engine\Domains\ModelQuery<static> lastChangedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> startedWith(string $place, string $requestKey)
 *
 * @mixin \Eloquent
 */
#[Table('automation_drafts')]
#[ReloadSignal(AutomationDraftEvent::class, AutomationDraftsEvent::class)]
final class AutomationDraft extends RootModel implements ApiRecordProvider
{
    use BelongsToOneActor;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'fields' => '{}',
        'version' => 1,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = ['agent_actor_id', 'editor_actor_id', 'set_from', 'automation_id', 'request_key'];

    /**
     * {@inheritDoc}
     *
     * @column fields array<string, mixed>
     * @column agent_actor_id \App\Engine\Options\ClearableOption<string>
     * @column editor_actor_id \App\Engine\Options\ClearableOption<string>
     * @column set_from \App\Engine\Options\ClearableOption<string>
     * @column automation_id \App\Engine\Options\ClearableOption<string>
     * @column request_key \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'agent_actor_id' => ClearableOption::class,
            'editor_actor_id' => ClearableOption::class,
            'set_from' => ClearableOption::class,
            'automation_id' => ClearableOption::class,
            'request_key' => ClearableOption::class,
            'version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new draft in the record; the draft the actor already started there with the same request.
     *
     * @param  Actor  $actor
     * @param  string  $place
     * @param  DraftDefinition  $definition
     * @param  Option<string>  $requestKey
     * @param  EditorAccess  $access
     * @return self
     */
    public static function create(
        Actor $actor,
        string $place,
        DraftDefinition $definition,
        Option $requestKey,
        EditorAccess $access,
    ): self {
        foreach ($requestKey as $key) {
            $started = self::query()->forActorId($actor->actorId())->startedWith($place, $key)->option();

            foreach ($started as $draft) {
                return $draft;
            }
        }

        $draft = new self();

        $draft->setActor($actor);

        $draft->place = $place;
        $draft->fields = $definition->fields;
        $draft->request_key = $requestKey;

        $access->assertMayCreate($actor, $draft->homeReference());

        $draft->keepEditor($actor, $access);
        $draft->save();
        $draft->raise(new AutomationDraftCreated($draft->id, $draft->place));

        return $draft;
    }

    // ----------[ Mutations ]----------

    /**
     * Fills in, changes or forgets only the given fields, whatever version they were changed on: what somebody else
     * filled in meanwhile stays.
     *
     * @param  Actor  $editor
     * @param  array<string, mixed>  $change
     * @param  EditorAccess  $access
     */
    public function change(Actor $editor, array $change, EditorAccess $access): void
    {
        $this->fields = $this->definition()->with($change)->fields;

        $this->keepEditor($editor, $access);

        $this->saveNextVersion();
    }

    /**
     * Leaves the draft to an agent, which fills it in and whose user answers for it.
     */
    public function handTo(string $agentActorId): void
    {
        $this->agent_actor_id = $agentActorId;

        $this->save();
    }

    /**
     * Moves the draft to another record.
     */
    public function moveTo(RecordReference $home): void
    {
        $this->raise(new AutomationDraftDeleted($this->id, $this->place));

        $this->place = $home->toText();

        $this->saveNextVersion();
    }

    /**
     * Keeps the hidden automation the draft is tried with.
     */
    public function keepTrial(Automation $trial): void
    {
        $this->automation_id = $trial->id;

        $this->save();

        $this->raise(new AutomationDraftTried($this->id, $this->place));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new AutomationDraftDeleted($this->id, $this->place));

        return $deleted;
    }

    /**
     * Deletes every draft of the place at once.
     */
    public static function deleteIn(string $place): void
    {
        $drafts = self::query()->where('place', $place);
        $draftIds = $drafts->clone()->textsOf('id');
        $first = $drafts->clone()->first();

        $drafts->delete();

        $first?->raise(new AutomationDraftsDeleted($draftIds, $place));
    }

    // ----------[ Getters ]----------

    /**
     * The runs its agent makes on its place; none without an agent.
     *
     * @return Option<DriverRunFilters>
     */
    public function agentRuns(): Option
    {
        return $this->agent_actor_id->map(
            fn (string $id): DriverRunFilters => DriverRunFilters::byActors($id)->forSubjects($this->place),
        );
    }

    /**
     * What is known of the automation so far.
     */
    public function definition(): DraftDefinition
    {
        return new DraftDefinition($this->fields);
    }

    /**
     * The record the draft stands in.
     */
    public function homeReference(): RecordReference
    {
        return RecordReference::fromText($this->place);
    }

    /**
     * The hidden automation the draft was tried with; none before its first run.
     *
     * @return Option<Automation>
     */
    public function trial(): Option
    {
        return $this->automation_id->flatMap(
            static fn (string $id): Option => Automation::query()->whereKey($id)->option(),
        );
    }

    /**
     * The last time it was tried; none for a draft that never ran.
     *
     * @return Option<AutomationRun>
     */
    public function lastRun(): Option
    {
        return $this->automation_id->flatMap(
            static fn (string $id): Option => AutomationRun::query()->newestOf($id)->option(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AutomationDraftResource
    {
        return AutomationDraftResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to act on another version of the draft than it has now, as nobody saw this one.
     */
    public function assertVersion(int $version): void
    {
        if ($this->version !== $version) {
            throw AutomationRefused::draftChanged();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Remembers who changed the draft last, and the last agent that did, whose user answers for it, with the chat it did
     * so from.
     */
    private function keepEditor(Actor $editor, EditorAccess $access): void
    {
        $this->editor_actor_id = $editor->actorId();

        if (! $access->isAgent($editor)) {
            return;
        }

        $this->agent_actor_id = $editor->actorId();

        foreach ($access->otherChatOf($editor, $this->homeReference()) as $chat) {
            $this->set_from = $chat->toText();
        }
    }

    /**
     * Saves the draft as its next version.
     */
    private function saveNextVersion(): void
    {
        $this->version++;

        $this->save();

        $this->raise(new AutomationDraftChanged($this->id, $this->place));
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the drafts that stand in the record.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $place
     */
    #[Scope]
    protected function in(Builder $query, RecordReference $place): void
    {
        $query->where('place', $place->toText());
    }

    /**
     * Keeps the drafts that stand in one of the records.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $places
     */
    #[Scope]
    protected function inAnyOf(Builder $query, array $places): void
    {
        $query->whereIn('place', $places);
    }

    /**
     * Keeps the draft a request started in the record.
     *
     * @param  Builder<self>  $query
     * @param  string  $place
     * @param  string  $requestKey
     */
    #[Scope]
    protected function startedWith(Builder $query, string $place, string $requestKey): void
    {
        $query->where('place', $place)->where('request_key', $requestKey);
    }

    /**
     * Orders the drafts by when they were changed, the last one first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastChangedFirst(Builder $query): void
    {
        $query->latest('updated_at')->latest('id');
    }
}
