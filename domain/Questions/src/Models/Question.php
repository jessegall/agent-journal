<?php

declare(strict_types=1);

namespace Domain\Questions\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\NumberedRecord;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\QuestionActionsData;
use Domain\Questions\Data\QuestionListItemData;
use Domain\Questions\Data\QuestionReaderData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Dto\QuestionOrigin;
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
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property string $context
 * @property Option<string> $answer
 * @property QuestionStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Option<string> $inbox_id
 * @property-read Inbox|null $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newestOpenFirst(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> open()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('questions')]
final class Question extends RootModel implements ActionableRecord, ListedRecord, NumberedRecord, ReadableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;
    use QuestionRelationApi;

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'title';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => QuestionStatus::Open->value,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => QuestionStatus::class,
            'answer' => OptionCast::class,
            'inbox_id' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new question with the next question number, from the origin given.
     */
    public static function create(Actor $actor, QuestionOrigin $origin, CreateQuestionData $data): self
    {
        $question = new self();

        $question->fillFromData($data);

        $question->actor_id = $actor->getKey();
        $question->inbox_id = $origin->runSubject->flatMap(InboxSubject::inboxIdOf(...));
        $question->number = NumberAllocator::of(self::class)->next();

        $question->save();

        $question->raise(new QuestionCreated($question->id, $question->number, $origin->runSubject));

        return $question;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the question by the given values and raises its update event.
     */
    public function updateWith(UpdateQuestionData $data): void
    {
        $this->fillFromData($data, $this->assertCanSet(...));
        $this->save();
        $this->raise(new QuestionUpdated($this->id, $this->number, $this->status));
    }

    /**
     * Gives the open question its answer, which ends it, and raises its answered event.
     */
    public function answer(AnswerQuestionData $data): void
    {
        $this->assertOpen();

        $this->fillFromData($data);

        $this->status = QuestionStatus::Answered;

        $this->save();

        $this->raise(new QuestionAnswered($this->id, $this->number, $data->answer));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new QuestionDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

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
            throw QuestionRefused::ended($this->number, QuestionStatus::Answered->value);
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
     * The question's actions: deleting it.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return QuestionActionsData::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            QuestionEvent::class,
        ];
    }

    // ----------[ Scopes ]----------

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
     * Keeps the questions put in the chat of the inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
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
}
