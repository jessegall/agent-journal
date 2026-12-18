<?php

declare(strict_types=1);

namespace Domain\Skills\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Concerns\TracksText;
use App\Engine\Domains\Contracts\NumberedRecord;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Core\Actors\Models;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\SkillActionsData;
use Domain\Skills\Data\SkillListItemData;
use Domain\Skills\Data\SkillReaderData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Events\SkillCreated;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Events\SkillEvent;
use Domain\Skills\Events\SkillRead;
use Domain\Skills\Events\SkillUpdated;
use Domain\Skills\Exceptions\SkillRefused;
use Domain\Skills\Models\Concerns\Api\SkillRelationApi;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\Support\SkillFolderName;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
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
 * @property Option<string> $text_actor_id
 * @property string $folder_name
 * @property-read Collection<int, SkillReader> $readers
 * @property-read int|null $readers_count
 * @property-read Models\Actor|null $textActor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inFolders(list<string> $folderNames)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> oldestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> required()
 * @method static \App\Engine\Domains\ModelQuery<static> withFolderOf(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('skills')]
final class Skill extends RootModel implements ActionableRecord, ListedRecord, NumberedRecord, ReadableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;
    use SkillRelationApi;
    use TracksText;

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'name';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_required' => false,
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
            'text_actor_id' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new skill with the next skill number and the folder name of its name; refused when another skill has that folder
     * name.
     *
     * @param  Actor  $actor
     * @param  Option<self>  $sameFolder
     * @param  CreateSkillData  $data
     * @return self
     */
    public static function create(Actor $actor, Option $sameFolder, CreateSkillData $data): self
    {
        $skill = new self();

        $skill->assertFolderFree($data->name, $sameFolder);

        $skill->fillFromData($data);

        $skill->folder_name = SkillFolderName::of($skill->name);

        $skill->actor_id = $actor->getKey();

        $skill->trackText();

        $skill->number = NumberAllocator::of(self::class)->next();

        $skill->save();

        $skill->raise(new SkillCreated($skill->id, $skill->number));

        return $skill;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the skill by the given values, its folder name with its name, and raises its update event; refused when
     * another skill has the new folder name.
     *
     * @param  Option<self>  $sameFolder
     * @param  UpdateSkillData  $data
     * @return void
     */
    public function updateWith(Option $sameFolder, UpdateSkillData $data): void
    {
        $this->assertFolderFree($data->nameOr($this->name), $sameFolder);

        $this->fillFromData($data);

        $this->folder_name = SkillFolderName::of($this->name);

        $this->trackText();
        $this->save();
        $this->raise(new SkillUpdated($this->id, $this->number));
    }

    /**
     * Records that the actor read the skill; nothing for an actor who read it already.
     */
    public function read(Actor $actor): void
    {
        if (! $this->isReadBy($actor)) {
            $this->createReader($actor);
        }

        $this->raise(new SkillRead($this->id, $actor->getKey(), $this->name));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new SkillDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor has read the skill.
     */
    public function isReadBy(Actor $actor): bool
    {
        return $this->hasReadingsBy($actor);
    }

    // ----------[ Getters ]----------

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

    // ----------[ Relations ]----------

    /**
     * The actors who read the skill.
     *
     * @return HasMany<SkillReader, $this>
     */
    public function readers(): HasMany
    {
        return $this->hasMany(SkillReader::class);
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a name whose folder name another skill has, naming both skills.
     *
     * @param  string  $name
     * @param  Option<self>  $sameFolder
     * @return void
     */
    private function assertFolderFree(string $name, Option $sameFolder = new None()): void
    {
        foreach ($sameFolder->filter(fn (self $other): bool => $other->id !== $this->id) as $other) {
            throw SkillRefused::folderTaken($name, $other->name, $other->folder_name);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The readings of the skill by the actor; nothing for an actor who has not read it.
     *
     * @param  Actor  $actor
     * @return HasMany<SkillReader, $this>
     */
    public function readingsBy(Actor $actor): HasMany
    {
        return $this->readers()->ofActor($actor);
    }

    // ----------[ Queries ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            SkillEvent::class,
        ];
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
     * Limits the skills to the one with the folder name of a skill of that name; a folder name is always in lower case.
     *
     * @param  Builder<self>  $query
     * @param  string  $name
     * @return void
     */
    #[Scope]
    protected function withFolderOf(Builder $query, string $name): void
    {
        $query->where('folder_name', SkillFolderName::of($name));
    }

    /**
     * The skill's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return SkillActionsData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function trackedText(): string
    {
        return implode("\n", [$this->name, $this->description, $this->body]);
    }
}
