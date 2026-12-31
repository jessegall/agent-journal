<?php

declare(strict_types=1);

namespace Domain\Questions\Models;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Concerns\SharedWithItsUser;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Data\EventOrigin;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\FoundByAny;
use App\Engine\Domains\Ids;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\PrivateRecord;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\QuestionActionsData;
use Domain\Questions\Data\QuestionChoiceData;
use Domain\Questions\Data\QuestionListItemData;
use Domain\Questions\Data\QuestionReaderData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Dto\QuestionOrigin;
use Domain\Questions\Enums\AnswererType;
use Domain\Questions\Enums\QuestionAnswerer;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Events\QuestionDeleted;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Events\QuestionUpdated;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Concerns\Api\QuestionRelationApi;
use Domain\Questions\Resources\QuestionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A choice only the user can make, put with its context and answered once. The root of the Questions domain.
 *
 * @implements ApiRecordProvider<QuestionResource>
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property string $context
 * @property ClearableOption<string> $answer
 * @property QuestionStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $inbox_id
 * @property DataCollection<int, QuestionChoiceData> $choices
 * @property bool $takes_several
 * @property ClearableOption<string> $shown_inbox_id
 * @property ClearableOption<string> $parent_actor_id
 * @property ClearableOption<string> $answered_by_actor_id
 * @property QuestionAnswerer $answerer
 * @property Carbon|null $answered_at
 * @property ClearableOption<AnswererType> $answered_by_type
 * @property-read Inbox|null $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> answerableBy(\App\Engine\Actors\Contracts\Actor $actor, list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> answered()
 * @method static \App\Engine\Domains\ModelQuery<static> askedBelow(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> firstAsked(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forPanelList()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOpenFirst(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> open()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> visibleTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[TakesComments]
#[Table('questions')]
#[SequenceNumber('number')]
#[ReloadSignal(QuestionEvent::class)]
#[Searchable('title', 'context', 'answer')]
#[FoundAs(Icon::Help, 'questions.search.question')]
#[Mentionable(['question'], [
    'number' => ColumnMatch::Number,
    'title' => ColumnMatch::CloseText,
])]
final class Question extends RootModel implements
    ActionableRecord,
    ApiRecordProvider,
    ListedRecord,
    PrivateRecord,
    ReadableRecord,
    SearchableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;
    use QuestionRelationApi;
    use SharedWithItsUser;

    protected const string WORDS_COLUMN = 'title';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => QuestionStatus::Open,
        'choices' => '[]',
        'takes_several' => false,
        'answerer' => QuestionAnswerer::Anyone,
    ];

    /**
     * The answers to choose from are given with the form of the question; the parent is told, and neither it nor who answered is sent out.
     *
     * @var list<string>
     */
    protected $hidden = ['choices', 'parent_actor_id', 'answered_by_actor_id'];

    /**
     * The name of who answered, once it was read for many questions at once.
     *
     * @var Option<string>
     */
    private Option $answererName;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => QuestionStatus::class,
            'answer' => ClearableOption::class,
            'inbox_id' => ClearableOption::class,
            'shown_inbox_id' => ClearableOption::class,
            'parent_actor_id' => ClearableOption::class,
            'answered_by_actor_id' => ClearableOption::class,
            'answered_at' => 'datetime',
            'answered_by_type' => ClearableOption::asCast(AnswererType::class),
            'choices' => DataCollection::asCast(QuestionChoiceData::class),
            'takes_several' => 'boolean',
            'answerer' => QuestionAnswerer::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new question with the next question number, from the origin given.
     */
    public static function create(Actor $actor, QuestionOrigin $origin, CreateQuestionData $data): self
    {
        $question = new self();

        $question->setActor($actor);

        $question->fillFromData($data);

        $question->shown_inbox_id = $origin->shownInboxId;
        $question->parent_actor_id = $origin->parentActorId;
        $question->inbox_id = $origin->inboxId();

        $question->save();

        $question->raise(new QuestionCreated(
            $question->id,
            $question->number,
            $actor->actorId(),
            $origin->runSubject,
            $origin->parentActorId,
        ));

        return $question;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the question the name of who answered it, when someone did.
     *
     * @param  Option<string>  $name
     */
    public function withAnswererName(Option $name = new None()): void
    {
        $this->answererName = $name;
    }

    /**
     * Changes the question by the given values and raises its update event.
     */
    public function updateWith(Actor $changer, UpdateQuestionData $data): bool
    {
        $before = $this->status;

        $this->fillFromData($data, $this->assertCanSet(...));

        if ($this->isAnsweredSince($before)) {
            $this->noteAnswerer($changer->actorId());
        }

        $this->save();

        $this->raise(new QuestionUpdated(
            $this->id,
            $this->number,
            $this->actor_id,
            $this->status,
            $changer->actorId(),
            $before->is(QuestionStatus::Open),
            $this->wasChanged(['title', 'context']),
            $this->parent_actor_id,
            $data->givenReason(),
        ));

        return $this->isAnsweredSince($before);
    }

    /**
     * Gives the open question its answer, by what caused it, and ends it.
     *
     * @param  AnswerQuestionData  $data
     * @param  EventOrigin  $origin
     */
    public function answer(AnswerQuestionData $data, EventOrigin $origin): void
    {
        $this->assertOpen();

        $this->fillFromData($data);

        $this->status = QuestionStatus::Answered;

        $this->noteAnswerer($origin->actorId);

        $this->save();

        $this->recordAnswer($origin);
    }

    /**
     * Records an answer transition with its chat and cause.
     */
    public function recordAnswer(EventOrigin $origin): void
    {
        $inboxId = $this->answeredInboxId();

        $parentActorId = $this->parent_actor_id->filterNot(
            static fn (string $actorId): bool => $actorId === $origin->actorId,
        );

        $this->raise(new QuestionAnswered(
            $this->id,
            $this->number,
            $this->actor_id,
            $origin,
            $inboxId,
            new UserActorType()->includesAnyOf([$origin->actorId]),
            $parentActorId,
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $wasOpen = $this->status->is(QuestionStatus::Open);
        $deleted = (bool) parent::delete();

        $this->raise(new QuestionDeleted(
            $this->id,
            $this->number,
            $this->actor_id,
            $this->title,
            $wasOpen,
            $this->parent_actor_id,
        ));

        return $deleted;
    }

    // ----------[ Relations ]----------

    /**
     * The inbox of the question.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether no agent may answer it.
     */
    public function isForUserOnly(): bool
    {
        return $this->answerer === QuestionAnswerer::User;
    }

    /**
     * Whether the actor is the agent above the one that asked.
     */
    public function isOfChildOf(Actor $actor): bool
    {
        return $this->parent_actor_id->isSameAs(new Some($actor->actorId()));
    }

    /**
     * Whether the question got its answer after it stood at the status given.
     */
    private function isAnsweredSince(QuestionStatus $before): bool
    {
        return $before->is(QuestionStatus::Open) && $this->status->is(QuestionStatus::Answered);
    }

    // ----------[ Getters ]----------

    /**
     * The name of who answered, when it was read for many questions at once; none otherwise.
     *
     * @return Option<string>
     */
    public function readAnswererName(): Option
    {
        return $this->answererName ?? new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of(
            $this,
            'questions.show',
            "#{$this->number} {$this->title}",
        )->withLine($this->status->label());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): QuestionResource
    {
        return QuestionResource::from($this);
    }

    /**
     * The question with its status, its answer once it has one, and its context.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return QuestionReaderData::from($this);
    }

    /**
     * The question as an item of the questions list.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return QuestionListItemData::from($this);
    }

    /**
     * The question's actions: deleting it.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return QuestionActionsData::from($this);
    }

    /**
     * The chat the question is answered in: that of the user the work began with, or else the one it was asked in.
     *
     * @return Option<string>
     */
    public function answeredInboxId(): Option
    {
        return $this->shown_inbox_id->orElse($this->inbox_id);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a given status the question cannot change to; any other value is free.
     */
    private function assertCanSet(mixed $value): void
    {
        if ($value instanceof QuestionStatus) {
            $this->assertCanChangeTo($value);
            $this->assertAnsweredFor($value);
        }
    }

    /**
     * Refuses a change of status when the question has ended.
     */
    private function assertCanChangeTo(QuestionStatus $status): void
    {
        $this->status->assertCanChangeTo($status, fn () => QuestionRefused::ended($this->number, $status->value));
    }

    /**
     * Refuses an answer once the question has ended.
     */
    private function assertOpen(): void
    {
        if ($this->status->isEnded()) {
            throw QuestionRefused::closed($this->number);
        }
    }

    /**
     * Refuses the answered status for a question that has no answer.
     */
    private function assertAnsweredFor(QuestionStatus $status): void
    {
        $lacksAnswer = $status->is(QuestionStatus::Answered) && $this->answer->isEmpty();

        if ($lacksAnswer) {
            throw QuestionRefused::withoutAnswer($this->number);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Keeps who gave the answer, whether that is a user, and when.
     */
    private function noteAnswerer(string $actorId): void
    {
        $type = AnswererType::Agent;

        if (new UserActorType()->includesAnyOf([$actorId])) {
            $type = AnswererType::User;
        }

        $this->answered_by_actor_id = new Some($actorId);
        $this->answered_by_type = new Some($type);
        $this->answered_at = Carbon::now();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the questions that have their answer.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function answered(Builder $query): void
    {
        $query->where('status', QuestionStatus::Answered);
    }

    /**
     * Keeps the questions that wait for their answer.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', QuestionStatus::Open);
    }

    /**
     * Keeps the questions of the agents the actor started.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function askedBelow(Builder $query, string $actorId): void
    {
        $query->where('parent_actor_id', $actorId);
    }

    /**
     * Keeps the questions put in the chat of the inbox, or shown there for a child agent that asked them elsewhere.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        FoundByAny::keep($query, [
            self::query()->where('inbox_id', $inboxId)->select('id')->toBase(),
            self::query()->where('shown_inbox_id', $inboxId)->select('id')->toBase(),
        ]);
    }

    /**
     * Keeps the questions the actor may answer: those in a chat it may write in, and those of the agents of its user.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     * @param  list<string>  $actorIds  the actor with the agents of its user
     */
    #[Scope]
    protected function answerableBy(Builder $query, Actor $actor, array $actorIds): void
    {
        $inboxIds = app(InboxesApi::class)->findMany(InboxFilters::writableBy($actor), new Ids());

        self::keepAskedByOrIn($query, $actorIds, $inboxIds);
    }

    /**
     * Keeps the questions the actor may see: those in a chat it may read, those of the agents of its user, and all of them
     * for an owner of the journal.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function visibleTo(Builder $query, Actor $actor): void
    {
        if (app(JournalOwners::class)->includes($actor)) {
            return;
        }

        $inboxIds = app(InboxesApi::class)->findMany(InboxFilters::visibleTo($actor), new Ids());
        $actorIds = app(ActorUserReader::class)->idsBeside($actor);

        self::keepAskedByOrIn($query, $actorIds, $inboxIds);
    }

    /**
     * Keeps the few questions that wait for their answer with the highest numbers, the highest first.
     *
     * @param  Builder<self>  $query
     * @param  int  $count
     */
    #[Scope]
    protected function newestOpenFirst(Builder $query, int $count): void
    {
        $query->where('status', QuestionStatus::Open)->orderByDesc('number')->limit($count);
    }

    /**
     * Keeps the few questions with the lowest numbers, the lowest first.
     *
     * @param  Builder<self>  $query
     * @param  int  $count
     */
    #[Scope]
    protected function firstAsked(Builder $query, int $count): void
    {
        $query->orderBy('number')->limit($count);
    }

    /**
     * Gives the questions with only what an item of a list shows, the last changed first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forPanelList(Builder $query): void
    {
        $query->select(
            ['id', 'number', 'title', 'context', 'status', 'created_at', 'updated_at'],
        )->latest('updated_at');
    }

    /**
     * Keeps the questions those actors asked, and those in or shown in those chats.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     * @param  list<string>  $inboxIds
     */
    private static function keepAskedByOrIn(Builder $query, array $actorIds, array $inboxIds): void
    {
        $query->where(static function (Builder $questions) use ($actorIds, $inboxIds): void {
            $questions->whereIn('actor_id', $actorIds)
                ->orWhereIn('inbox_id', $inboxIds)
                ->orWhereIn('shown_inbox_id', $inboxIds);
        });
    }
}
