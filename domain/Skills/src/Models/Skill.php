<?php

declare(strict_types=1);

namespace Domain\Skills\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Attributes\TextColumns;
use App\Engine\Domains\Concerns\HasDrafts;
use App\Engine\Domains\Concerns\KeepsRevisions;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Concerns\TracksText;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Data\SkillActionsData;
use Domain\Skills\Data\SkillListItemData;
use Domain\Skills\Data\SkillReaderData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Events\SkillCreated;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Events\SkillDrafted;
use Domain\Skills\Events\SkillEvent;
use Domain\Skills\Events\SkillPublished;
use Domain\Skills\Events\SkillRead;
use Domain\Skills\Events\SkillRestored;
use Domain\Skills\Events\SkillTextWritten;
use Domain\Skills\Events\SkillUpdated;
use Domain\Skills\Exceptions\SkillRefused;
use Domain\Skills\Models\Concerns\Api\SkillRelationApi;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\States\ReadSkillsState;
use Domain\Skills\Support\SkillFolderName;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * Instructions an agent reads before a kind of work: a name, when to read it, and its Markdown body. The root of the
 * Skills domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property string $description
 * @property string $body
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_required
 * @property string|null $text_digest
 * @property ClearableOption<string> $text_actor_id
 * @property string $folder_name
 * @property ClearableOption<string> $drafter_id
 * @property int $text_version
 * @property string|null $shipped_key
 * @property string|null $shipped_digest
 * @property-read Collection<int, SkillRevision> $revisions
 * @property-read int|null $revisions_count
 * @property-read Models\Actor|null $textActor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> draftedBy(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inFolders(list<string> $folderNames)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> openTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> published()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> readable()
 * @method static \App\Engine\Domains\ModelQuery<static> required()
 * @method static \App\Engine\Domains\ModelQuery<static> shippedAs(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> shippedOutside(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> shippedUnder(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutText()
 * @method static \App\Engine\Domains\ModelQuery<static> written()
 *
 * @mixin \Eloquent
 */
#[TakesComments]
#[Table('skills')]
#[SequenceNumber('number')]
#[ReloadSignal(SkillEvent::class)]
#[Searchable('name', 'description', 'body')]
#[TextColumns('name', 'body', 'description')]
#[Mentionable(['skill'], [
    'number' => ColumnMatch::Number,
    'name' => ColumnMatch::CloseText,
])]
final class Skill extends RootModel implements
    ActionableRecord,
    ListedRecord,
    ReadableRecord,
    SearchableRecord,
    WrittenText
{
    use BelongsToOneActor;
    use HasDrafts;

    /**
     * @use KeepsRevisions<SkillRevision>
     */
    use KeepsRevisions;

    use MatchesNumber;
    use MatchesWords;
    use SkillRelationApi;
    use TracksText;

    /**
     * The start of the folder name of every skill the journal ships, so its skills never take a user's name.
     */
    public const string SHIPPED_PREFIX = 'journal-';

    protected const string WORDS_COLUMN = 'name';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_required' => false,
        'text_version' => 1,
    ];

    /**
     * @column folder_name string
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'text_actor_id' => ClearableOption::class,
            'drafter_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new skill with the next skill number and the folder name of its name; refused when another skill has that folder
     * name.
     *
     * @param  Actor  $actor
     * @param  CreateSkillData  $data
     * @return self
     */
    public static function create(Actor $actor, CreateSkillData $data): self
    {
        $skill = new self();

        $skill->fillFromData($data);

        $skill->setActor($actor);
        $skill->setFolder();

        $skill->trackText();
        $skill->save();
        $skill->createRevision($actor);
        $skill->raise(new SkillCreated($skill->id, $skill->number));

        return $skill;
    }

    /**
     * The empty draft the actor left, or a new one; it has no version while it is empty.
     */
    public static function draft(Actor $actor): self
    {
        foreach (self::query()->draftedBy($actor)->withoutText()->option() as $left) {
            return $left;
        }

        $draft = new self();

        $draft->setActor($actor);

        $draft->folder_name = (string) Str::ulid();
        $draft->drafter_id = $actor->actorId();

        $draft->save();
        $draft->refresh();
        $draft->raise(new SkillDrafted($draft->id, $draft->number));

        return $draft;
    }

    /**
     * A new skill the journal ships, in a folder named with the journal's prefix.
     */
    public static function createShipped(Actor $actor, ShippedSkillData $data): self
    {
        $skill = new self();

        $skill->fillFromData($data->skill);

        $skill->setActor($actor);

        $skill->shipped_key = $data->key;

        $skill->setFolder();

        $skill->trackText();

        $skill->shipped_digest = $skill->text_digest;

        $skill->save();
        $skill->createRevision($actor);
        $skill->raise(new SkillCreated($skill->id, $skill->number));

        return $skill;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives a skill the journal ships its text, folder and whether agents must read it as this version ships it.
     */
    public function updateShipped(Actor $actor, ShippedSkillData $data): void
    {
        if (! $this->differsFromShipped($data)) {
            return;
        }

        $this->name = $data->skill->name;
        $this->description = $data->skill->description;
        $this->body = $data->skill->body;
        $this->is_required = $data->skill->isRequired;

        $this->setFolder();

        $this->trackText();

        $this->shipped_digest = $this->text_digest;

        $this->saveText($actor, isNewRevision: true);

        $this->raise(new SkillUpdated($this->id, $this->number));
    }

    /**
     * Takes away a skill the journal no longer ships.
     */
    public function removeShipped(): void
    {
        parent::delete();

        $this->raiseDeleted();
    }

    /**
     * Ends the draft, so everybody finds the skill and agents can get it; refused without a name.
     */
    public function publish(): void
    {
        $this->assertTitled();

        $this->setFolder();

        $this->drafter_id->clear();

        $this->save();

        $this->raise(new SkillPublished($this->id, $this->number));
    }

    /**
     * Gives the skill the text of the version again, as a version of its own, so the text it had stays in the history.
     */
    public function restore(Actor $actor, SkillRevision $revision): void
    {
        $this->assertNotShipped();

        $this->setTextOf($revision);
        $this->setFolder();

        $this->trackText();
        $this->saveText($actor, isNewRevision: true);
        $this->raise(new SkillRestored($this->id, $this->number));
    }

    /**
     * Changes the skill by the given values, its folder name with its name, and raises its update event; refused when
     * another skill has the new folder name.
     *
     * @param  Actor  $actor
     * @param  UpdateSkillData  $data
     * @param  bool  $isNewRevision
     * @return void
     */
    public function updateWith(Actor $actor, UpdateSkillData $data, bool $isNewRevision = false): void
    {
        $this->assertNotShipped();
        $this->assertNewestText($data->textVersion);

        $this->fillFromData($data);

        if (! $this->isDraft()) {
            $this->setFolder();
        }

        $this->trackText();

        $this->saveText($actor, $isNewRevision);

        if ($data->isWritten()) {
            $this->raise(new SkillTextWritten($this->id, $this->number));
        } else {
            $this->raise(new SkillUpdated($this->id, $this->number));
        }
    }

    /**
     * Records that the actor read the skill; nothing for an actor who read it already.
     */
    public function read(Actor $actor): void
    {
        $this->raise(new SkillRead($this->id, $actor->actorId(), $this->name));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $this->assertNotShipped();

        $deleted = (bool) parent::delete();

        $this->raiseDeleted();

        return $deleted;
    }

    // ----------[ Relations ]----------

    /**
     * Every version of the text.
     *
     * @return HasMany<SkillRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(SkillRevision::class);
    }

    /**
     * The text actor of the skill.
     *
     * @return BelongsTo<Models\Actor, $this>
     */
    public function textActor(): BelongsTo
    {
        return $this->belongsTo(Models\Actor::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the skill comes with the journal.
     */
    #[Override]
    public function isShipped(): bool
    {
        return $this->shipped_key !== null;
    }

    /**
     * Whether the skill differs from how this version of the journal ships it: its text, folder or being required.
     */
    public function differsFromShipped(ShippedSkillData $data): bool
    {
        $shipped = self::textOf($data->skill->name, $data->skill->description, $data->skill->body);
        $folder = SkillFolderName::of(self::SHIPPED_PREFIX.$data->skill->name);

        return $this->trackedText() !== $shipped
            || $this->folder_name !== $folder
            || $this->is_required !== $data->skill->isRequired;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'skills.show', "#{$this->number} {$this->name}");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): SkillResource
    {
        return SkillResource::from($this);
    }

    /**
     * The skill with its description and its body.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return SkillReaderData::from($this);
    }

    /**
     * The skill as an item of the skills list.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return SkillListItemData::from($this);
    }

    /**
     * The skill's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return SkillActionsData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to change or delete a skill the journal ships, which the next update would bring back as it shipped it.
     */
    private function assertNotShipped(): void
    {
        if ($this->isShipped()) {
            throw SkillRefused::shipped($this->name);
        }
    }

    /**
     * Refuses a folder another skill has.
     */
    private function assertFolderFree(string $folder): void
    {
        $sameFolder = self::query()->inFolders([$folder])->whereKeyNot($this->id)->option();

        foreach ($sameFolder as $other) {
            throw SkillRefused::folderTaken($this->name, $other->name, $folder);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Notifies the agents that still have to read the skill that it is gone.
     */
    private function raiseDeleted(): void
    {
        $values = [['unreadIds' => [$this->id]]];
        $waitingActorIds = app(KnownFrameReader::class)->holdersMatching(ReadSkillsState::class, $values);

        $this->raise(new SkillDeleted($this->id, $this->number, $waitingActorIds));
    }

    /**
     * Gives the skill the folder of its name; refused when another skill has that folder.
     */
    private function setFolder(): void
    {
        $prefix = $this->isShipped() ? self::SHIPPED_PREFIX : '';
        $folder = SkillFolderName::of($prefix.$this->name);

        $this->assertFolderFree($folder);

        $this->folder_name = $folder;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function trackedText(): string
    {
        return self::textOf($this->name, $this->description, $this->body);
    }

    /**
     * The text an agent reads of a skill with these values.
     */
    private static function textOf(string $name, string $description, string $body): string
    {
        return implode("\n", [$name, $description, $body]);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the skill the journal ships under the key.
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
     * Limits the query to the skills the journal ships under one of the keys.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function shippedUnder(Builder $query, array $keys): void
    {
        $query->whereIn('shipped_key', $keys);
    }

    /**
     * Limits the query to the skills the journal ships under none of the keys.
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
     * Limits the query to the skills every agent must read.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function required(Builder $query): void
    {
        $query->where('is_required', true);
    }

    /**
     * Orders the skills by number, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestNumberFirst(Builder $query): void
    {
        $query->orderBy('number');
    }

    /**
     * Limits the skills to those of the folder names.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $folderNames
     */
    #[Scope]
    protected function inFolders(Builder $query, array $folderNames): void
    {
        $query->whereIn('folder_name', $folderNames);
    }

    /**
     * Limits the skills to those that say when to read them, as an agent cannot use one that does not.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function readable(Builder $query): void
    {
        $query->whereNot('description', self::EMPTY_TEXT);
    }
}
