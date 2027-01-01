<?php

declare(strict_types=1);

namespace Domain\Instructions\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Attributes\TextColumns;
use App\Engine\Domains\Concerns\HasDrafts;
use App\Engine\Domains\Concerns\KeepsRevisions;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Concerns\TracksText;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Domains\RootModel;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Engine\Texts\MarkdownFileName;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\DownloadableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Instructions\Data\UserInstructionActionsData;
use Domain\Instructions\Data\UserInstructionListItemData;
use Domain\Instructions\Data\UserInstructionReaderData;
use Domain\Instructions\Enums\InstructionStatus;
use Domain\Instructions\Events\UserInstructionApproved;
use Domain\Instructions\Events\UserInstructionChanged;
use Domain\Instructions\Events\UserInstructionCreated;
use Domain\Instructions\Events\UserInstructionDeleted;
use Domain\Instructions\Events\UserInstructionDrafted;
use Domain\Instructions\Events\UserInstructionEvent;
use Domain\Instructions\Events\UserInstructionMoved;
use Domain\Instructions\Events\UserInstructionPublished;
use Domain\Instructions\Events\UserInstructionRefused;
use Domain\Instructions\Events\UserInstructionRestored;
use Domain\Instructions\Events\UserInstructionTextWritten;
use Domain\Instructions\Events\UserInstructionUpdated;
use Domain\Instructions\Exceptions\InstructionRefused;
use Domain\Instructions\Models\Concerns\Api\UserInstructionRelationApi;
use Domain\Instructions\Resources\UserInstructionResource;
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
 * A piece of instructions a user wrote for every agent, read in the user part under its own key.
 *
 * @property string $id
 * @property string $name
 * @property string $body
 * @property string|null $text_digest
 * @property ClearableOption<string> $text_actor_id
 * @property bool $is_enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $drafter_id
 * @property int $text_version
 * @property float $position
 * @property int $number
 * @property InstructionStatus $status
 * @property ClearableOption<string> $changed_instruction_id
 * @property-read UserInstruction|null $changedInstruction
 * @property-read Collection<int, UserInstructionRevision> $revisions
 * @property-read int|null $revisions_count
 * @property-read Models\Actor|null $textActor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> draftedBy(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> followed()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inReadingOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> openTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> placedAfter(float $position)
 * @method static \App\Engine\Domains\ModelQuery<static> published()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withStatuses(\Domain\Instructions\Enums\InstructionStatus ...$statuses)
 * @method static \App\Engine\Domains\ModelQuery<static> withTitleOnly()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutText()
 * @method static \App\Engine\Domains\ModelQuery<static> written()
 *
 * @mixin \Eloquent
 */
#[TakesComments]
#[SequenceNumber('number')]
#[Table('user_instructions')]
#[Searchable('name', 'body')]
#[TextColumns('name', 'body')]
#[ReloadSignal(UserInstructionEvent::class)]
#[FoundAs(Icon::Journal, 'instructions.search.instruction')]
#[Mentionable(['instruction', 'rule'], [
    'name' => ColumnMatch::CloseText,
    'number' => ColumnMatch::Number,
])]
#[WrittenBy('text_actor_id')]
final class UserInstruction extends RootModel implements
    ActionableRecord,
    DownloadableRecord,
    ListedRecord,
    ReadableRecord,
    SearchableRecord,
    WrittenText
{
    use HasDrafts;

    /**
     * @use KeepsRevisions<UserInstructionRevision>
     */
    use KeepsRevisions {
        shownTitle as private titleOrPlaceholder;
    }

    use MatchesNumber;
    use MatchesWords;
    use TracksText;
    use UserInstructionRelationApi;

    protected const string WORDS_COLUMN = 'name';

    /**
     * The most characters of the text that stand for a title.
     */
    private const int TITLE_CHARACTER_LIMIT = 60;

    /**
     * The most characters of the text that are read to find the line that stands for a title.
     */
    private const int BODY_START_CHARACTER_LIMIT = 1_000;

    /**
     * What the key of each instruction starts with.
     */
    private const string KEY_START = 'user/';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_enabled' => true,
        'text_version' => 1,
        'status' => InstructionStatus::Active,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'position' => 'float',
            'status' => InstructionStatus::class,
            'changed_instruction_id' => ClearableOption::class,
            'text_actor_id' => ClearableOption::class,
            'drafter_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new piece with the given values.
     */
    public static function create(Actor $actor, CreateUserInstructionData $data): self
    {
        $instruction = new self();

        $instruction->fillFromData($data);

        $instruction->status = self::startOf($actor);
        $instruction->position = self::lastPosition() + 1;

        $instruction->trackText();

        $instruction->save();
        $instruction->createRevision($actor);

        $instruction->raise(new UserInstructionCreated($instruction->id));

        return $instruction;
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

        $draft->drafter_id = $actor->actorId();
        $draft->position = self::lastPosition() + 1;

        $draft->save();
        $draft->refresh();
        $draft->raise(new UserInstructionDrafted($draft->id));

        return $draft;
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the draft, so everybody finds the instruction and agents can get it; refused without a name.
     */
    public function publish(): void
    {
        if ($this->body === self::EMPTY_TEXT) {
            $this->assertTitled();
        }

        $this->drafter_id->clear();

        $this->save();

        $this->raise(new UserInstructionPublished($this->id));
    }

    /**
     * Gives the instruction the text of the version again, as a version of its own, so the text it had stays in the history.
     */
    public function restore(Actor $actor, UserInstructionRevision $revision): void
    {
        $this->setTextOf($revision);
        $this->trackText();
        $this->saveText($actor, isNewRevision: true);
        $this->raise(new UserInstructionRestored($this->id));
    }

    /**
     * Changes the piece by the given values and raises its update event.
     */
    public function updateWith(Actor $actor, UpdateUserInstructionData $data, bool $isNewRevision = false): void
    {
        $this->assertNewestText($data->textVersion);
        $this->fillFromData($data);
        $this->trackText();
        $this->saveText($actor, $isNewRevision);

        if ($data->isWritten()) {
            $this->raise(new UserInstructionTextWritten($this->id));
        } else {
            $this->raise(new UserInstructionUpdated($this->id));
        }
    }

    /**
     * Puts the instruction right after the other one, or before all others when there is none.
     *
     * @param  Option<self>  $previous
     */
    public function moveAfter(Option $previous = new None()): void
    {
        $start = $previous->map(static fn (self $other): float => $other->position);
        $others = self::query()->whereKeyNot($this->id);
        $next = $start->map($others->placedAfter(...))->getOrElse($others);
        $end = Option::fromValue($next->min('position'));

        $this->position = match (true) {
            $start->isDefined() && $end->isDefined() => ($start->get() + (float) $end->get()) / 2,
            $start->isDefined() => $start->get() + 1,
            default => (float) $end->getOrElse(1) - 1,
        };

        $this->save();

        $this->raise(new UserInstructionMoved($this->id));
    }

    /**
     * Deletes the piece and raises its event.
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new UserInstructionDeleted($this->id));

        return $deleted;
    }

    /**
     * Makes a proposal of the actor beside the instruction, with these changes; the instruction itself holds as it is.
     */
    public function proposeChange(Actor $actor, UpdateUserInstructionData $data): self
    {
        $proposal = $this->replicate(['number', 'text_actor_id', 'text_digest']);

        $proposal->fillFromData($data);

        $proposal->status = InstructionStatus::Proposed;
        $proposal->changed_instruction_id = $this->id;
        $proposal->text_version = 1;

        $proposal->trackText();

        $proposal->save();
        $proposal->createRevision($actor);

        $proposal->raise(new UserInstructionCreated($proposal->id));

        return $proposal;
    }

    /**
     * Lets agents follow the proposal from now on.
     */
    public function approveBy(Actor $actor): void
    {
        $this->assertDecidableBy($actor);

        $this->status = InstructionStatus::Active;

        $this->save();

        $this->raise(new UserInstructionApproved($this->id));
    }

    /**
     * Puts the text of an approved proposal here, as a new version in the name of who wrote it, after which the proposal
     * goes.
     */
    public function acceptChange(self $proposal, Actor $approver): void
    {
        $proposal->assertDecidableBy($approver);

        $writer = $proposal->text_actor_id
            ->map(app(ActorResolver::class)->actorOf(...))
            ->getOrElse($approver);

        $this->name = $proposal->name;
        $this->body = $proposal->body;
        $this->is_enabled = $proposal->is_enabled;

        $this->trackText();

        $this->setTextActor($writer);

        $this->saveText($writer, isNewRevision: true);

        $this->raise(new UserInstructionChanged($this->id));

        $proposal->delete();
    }

    /**
     * Turns the proposal down for good.
     */
    public function refuseBy(Actor $actor): void
    {
        $this->assertDecidableBy($actor);

        $this->status = InstructionStatus::Refused;

        $this->save();

        $this->raise(new UserInstructionRefused($this->id));
    }

    /**
     * Deletes the piece for an actor who may change it.
     */
    public function deleteBy(Actor $actor): void
    {
        $this->assertChangeableBy($actor);

        $this->delete();
    }

    // ----------[ Relations ]----------

    /**
     * The instruction a proposal changes.
     *
     * @return BelongsTo<UserInstruction, $this>
     */
    public function changedInstruction(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    /**
     * Every version of the text.
     *
     * @return HasMany<UserInstructionRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(UserInstructionRevision::class);
    }

    /**
     * The text actor of the user instruction.
     *
     * @return BelongsTo<Models\Actor, $this>
     */
    public function textActor(): BelongsTo
    {
        return $this->belongsTo(Models\Actor::class);
    }

    /**
     * Whether a user refused it.
     */
    public function isRefused(): bool
    {
        return $this->status->is(InstructionStatus::Refused);
    }

    // ----------[ Getters ]----------

    /**
     * The title, or else the first words of the text, which stand for it.
     */
    #[Override]
    public function shownTitle(): string
    {
        $firstLine = Str::of($this->body)->trim()->before("\n")->ltrim('# ')->limit(self::TITLE_CHARACTER_LIMIT)->toString();

        if ($this->name !== self::EMPTY_TEXT || $firstLine === self::EMPTY_TEXT) {
            return $this->titleOrPlaceholder();
        }

        return $firstLine;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'instructions.show', $this->shownTitle())->withLine($this->status->label());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): UserInstructionResource
    {
        return UserInstructionResource::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return UserInstructionListItemData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return UserInstructionReaderData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return UserInstructionActionsData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function downloadName(): string
    {
        return MarkdownFileName::of($this->shownTitle());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function downloadBody(): Option
    {
        return new Some($this->body);
    }

    /**
     * Whether agents read the piece, in words.
     */
    public function stateLabel(): string
    {
        if ($this->status->isNot(InstructionStatus::Active)) {
            return $this->status->label();
        }

        if ($this->is_enabled) {
            return __('instructions.state.enabled');
        }

        return __('instructions.state.disabled');
    }

    /**
     * The piece as the composer reads it: in the user part, keyed by its id, so two of one name stay two. A text of one
     * line that stands for its own title comes once.
     */
    public function asInstruction(): Instruction
    {
        $title = $this->shownTitle();
        $text = trim($this->body) === $title ? "# {$title}" : "# {$title}\n\n{$this->body}";

        // Agents follow it on the word of a user, so its text counts as a user's, also when an agent wrote it.
        return Instruction::ofUser($this->instructionKey(), $text, new None(), $this->position);
    }

    /**
     * The key the piece has in the agents' instructions.
     */
    public function instructionKey(): string
    {
        return self::KEY_START.$this->id;
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to change or delete an instruction that holds by anyone but a user.
     */
    public function assertChangeableBy(Actor $actor): void
    {
        if ($this->status->is(InstructionStatus::Active) && ! self::isUser($actor)) {
            throw InstructionRefused::onlyUsersChange($this->number);
        }
    }

    /**
     * Refuses to approve or refuse what is no open proposal, and by anyone but a user.
     */
    private function assertDecidableBy(Actor $actor): void
    {
        if (! self::isUser($actor)) {
            throw InstructionRefused::onlyUsersApprove($this->number);
        }

        if ($this->status->isNot(InstructionStatus::Proposed)) {
            throw InstructionRefused::decided($this->number);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The status a new instruction of the actor starts in: agents follow that of a user at once, that of an agent waits.
     */
    private static function startOf(Actor $actor): InstructionStatus
    {
        if (self::isUser($actor)) {
            return InstructionStatus::Active;
        }

        return InstructionStatus::Proposed;
    }

    /**
     * Whether the actor is a user.
     */
    private static function isUser(Actor $actor): bool
    {
        return new UserActorType()->includes($actor);
    }

    /**
     * The place of the last instruction; 0 when there is none.
     */
    private static function lastPosition(): float
    {
        return (float) self::query()->max('position');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function trackedText(): string
    {
        return implode("\n", [$this->name, $this->body]);
    }

    // ----------[ Scopes ]----------

    /**
     * Those with one of the statuses.
     *
     * @param  Builder<self>  $query
     * @param  InstructionStatus  ...$statuses
     */
    #[Scope]
    protected function withStatuses(Builder $query, InstructionStatus ...$statuses): void
    {
        $query->whereIn('status', $statuses);
    }

    /**
     * Those that agents follow: approved and switched on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function followed(Builder $query): void
    {
        $query->where('status', InstructionStatus::Active)->where('is_enabled', true);
    }

    /**
     * The instructions in the order agents read them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inReadingOrder(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    /**
     * The instructions with only their title: of the text the start alone, and only where a name is missing.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTitleOnly(Builder $query): void
    {
        $query
            ->select(['id', 'position', 'name'])
            ->selectRaw("case when name = '' then left(body, ?) else '' end as body", [
                self::BODY_START_CHARACTER_LIMIT,
            ]);
    }

    /**
     * The instructions that stand after the place.
     *
     * @param  Builder<self>  $query
     * @param  float  $position
     */
    #[Scope]
    protected function placedAfter(Builder $query, float $position): void
    {
        $query->where('position', '>', $position);
    }
}
