<?php

declare(strict_types=1);

namespace Domain\Skills\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Attributes\TextColumns;
use App\Engine\Domains\Concerns\ComesShipped;
use App\Engine\Domains\Concerns\HasDrafts;
use App\Engine\Domains\Concerns\KeepsRevisions;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Concerns\TracksText;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\Contracts\ShippedRecord;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Domains\Data\ShippedPartsData;
use App\Engine\Domains\Data\ShippedPartValueData;
use App\Engine\Domains\Dto\ShippedVersion;
use App\Engine\Domains\RootModel;
use App\Engine\Domains\ShippedText;
use App\Engine\Options\ClearableOption;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Enums\Icon;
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
use Domain\Skills\Events\SkillShippedPartsChanged;
use Domain\Skills\Events\SkillTextKept;
use Domain\Skills\Events\SkillTextWritten;
use Domain\Skills\Events\SkillUpdated;
use Domain\Skills\Exceptions\SkillRefused;
use Domain\Skills\Models\Concerns\Api\SkillRelationApi;
use Domain\Skills\Publishing\SkillFileSource;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\States\ReadSkillsState;
use Domain\Skills\Support\SkillFolderName;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;
use Symfony\Component\Yaml\Yaml;

/**
 * Instructions an agent reads before a kind of work: a name, when to read it, and its Markdown body. The root of the
 * Skills domain.
 *
 * @implements ApiRecordProvider<SkillResource>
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
 * @property array<array-key, mixed> $shipped_digests
 * @property array<array-key, mixed> $offered_digests
 * @property array<array-key, mixed> $changed_parts
 * @property array<array-key, mixed> $replaced_parts
 * @property ClearableOption<string> $removed_at
 * @property-read Collection<int, SkillRevision> $revisions
 * @property-read int|null $revisions_count
 * @property-read Models\Actor|null $textActor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> changedFromShipped()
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
 * @method static \App\Engine\Domains\ModelQuery<static> removed()
 * @method static \App\Engine\Domains\ModelQuery<static> required()
 * @method static \App\Engine\Domains\ModelQuery<static> shippedAs(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> shippedOutside(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> shippedUnder(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> unchanged()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withRemoved()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutText()
 * @method static \App\Engine\Domains\ModelQuery<static> written()
 *
 * @mixin \Eloquent
 */
#[TakesComments]
#[Table('skills')]
#[SequenceNumber('number')]
#[ReloadSignal(SkillEvent::class)]
#[FoundAs(Icon::Book, 'skills.search.skill')]
#[Searchable('name', 'description', 'body')]
#[TextColumns('name', 'body', 'description')]
#[Mentionable(['skill'], [
    'number' => ColumnMatch::Number,
    'name' => ColumnMatch::CloseText,
])]
final class Skill extends RootModel implements
    ActionableRecord,
    ApiRecordProvider,
    ListedRecord,
    ReadableRecord,
    SearchableRecord,
    ShippedRecord,
    WrittenText
{
    use BelongsToOneActor;

    /**
     * @use KeepsRevisions<SkillRevision>
     */
    use ComesShipped, KeepsRevisions {
        ComesShipped::isShipped insteadof KeepsRevisions;
    }

    use HasDrafts;
    use MatchesNumber;
    use MatchesWords;
    use SkillRelationApi;
    use TracksText;

    /**
     * The start of the folder name of every skill the journal ships, so its skills never take a user's name.
     */
    public const string SHIPPED_PREFIX = 'journal-';

    /**
     * The part that holds the name, the description and the body of a shipped skill.
     */
    public const string TEXT_PART = 'text';

    /**
     * The part that says whether every agent must read a shipped skill.
     */
    public const string REQUIRED_PART = 'required';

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

        $skill->takeShipped(self::versionOf($data));

        $skill->save();
        $skill->createRevision($actor);
        $skill->raise(new SkillCreated($skill->id, $skill->number));

        return $skill;
    }

    /**
     * The skill as the data ships it, one text for each part.
     */
    public static function versionOf(ShippedSkillData $data): ShippedVersion
    {
        return new ShippedVersion($data->key, [
            self::TEXT_PART => self::partOfText($data->skill->name, $data->skill->description, $data->skill->body),
            self::REQUIRED_PART => ShippedText::of($data->skill->isRequired),
        ]);
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the parts of a shipped skill that nobody changed what this version ships.
     */
    public function updateShipped(Actor $actor, ShippedSkillData $data): void
    {
        $version = self::versionOf($data);

        if (! $this->isBehindShipped($version)) {
            return;
        }

        $this->takeShipped($version);

        $this->keepShippedChange($actor);
    }

    /**
     * Gives the parts of the skill what this version ships, keeping what they held to take back.
     *
     * @param  Actor  $actor
     * @param  ShippedSkillData  $data
     * @param  ShippedPartsData  $given
     * @return void
     */
    public function resetShipped(Actor $actor, ShippedSkillData $data, ShippedPartsData $given): void
    {
        $this->assertUserChanges($actor);

        $this->resetToShipped(self::versionOf($data), $given->parts);

        $this->keepShippedChange($actor);
    }

    /**
     * Gives the parts the last reset replaced their text again.
     */
    public function takeBackReset(Actor $actor): void
    {
        $this->assertUserChanges($actor);

        $this->takeBackReplaced();

        $this->keepShippedChange($actor);
    }

    /**
     * Keeps the user's text of the parts over the version the journal ships now.
     *
     * @param  Actor  $actor
     * @param  ShippedPartsData  $data
     * @return void
     */
    public function keepOwnText(Actor $actor, ShippedPartsData $data): void
    {
        $this->assertUserChanges($actor);

        $this->keepOwnParts($data->parts);

        $this->save();

        $this->raise(new SkillTextKept($this->id, $this->number));
    }

    /**
     * Puts back a skill a user deleted.
     */
    public function bringBack(Actor $actor): void
    {
        $this->clearRemoval($actor);

        $this->raise(new SkillUpdated($this->id, $this->number));
    }

    /**
     * Takes away a skill the journal no longer ships; one a user changed or deleted is kept.
     */
    public function removeShipped(): void
    {
        if ($this->staysWhenUnshipped()) {
            return;
        }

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
        $this->assertUserChanges($actor);
        $this->rememberShipped();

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
        $this->assertUserChanges($actor);
        $this->assertNewestText($data->textVersion);

        $this->rememberShipped();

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
        if ($this->isShipped()) {
            $this->markRemoved();

            $this->raiseDeleted();

            return true;
        }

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
     * Whether agents have to read it, now or as this version ships it.
     */
    public function isEssential(): bool
    {
        $required = ShippedText::digestOf(ShippedText::of(true));

        return $this->is_required || Arr::get($this->offered_digests, self::REQUIRED_PART) === $required;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shippedPartValues(): array
    {
        return [
            self::TEXT_PART => self::partOfText($this->name, $this->description, $this->body),
            self::REQUIRED_PART => ShippedText::of($this->is_required),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function setShippedPart(ShippedPartValueData $given): void
    {
        $value = $given->value;

        if ($given->part === self::REQUIRED_PART) {
            $this->is_required = $value === ShippedText::of(true);

            return;
        }

        $facts = Yaml::parse(SkillFileSource::frontMatterIn($value));

        $this->name = $facts['name'];
        $this->description = $facts['description'];
        $this->body = SkillFileSource::bodyIn($value);

        $this->setFolder();

        $this->trackText();
    }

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
     * Saves a change to the parts of a shipped skill as a version of its own, so the text it had stays in the history.
     */
    private function keepShippedChange(Actor $actor): void
    {
        $this->saveText($actor, isNewRevision: true);

        $this->raise(new SkillShippedPartsChanged($this->id, $this->number));
    }

    /**
     * The name, the description and the body as the one text of a part, as a SKILL.md holds them.
     */
    private static function partOfText(string $name, string $description, string $body): string
    {
        $facts = Yaml::dump([
            'name' => $name,
            'description' => $description,
        ]);

        return "---\n{$facts}---\n\n{$body}";
    }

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
        return implode("\n", [$this->name, $this->description, $this->body]);
    }

    // ----------[ Scopes ]----------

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
