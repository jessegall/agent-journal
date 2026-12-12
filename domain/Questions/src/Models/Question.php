<?php

declare(strict_types=1);

namespace Domain\Questions\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\QuestionActionsData;
use Domain\Questions\Data\QuestionListItemData;
use Domain\Questions\Data\QuestionReaderData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Events\QuestionDeleted;
use Domain\Questions\Events\QuestionUpdated;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Resources\QuestionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * A choice only the user can make, asked with its context and answered once. The root of the Questions domain.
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
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('questions')]
final class Question extends RootModel implements ActionableRecord, ListedRecord, ReadableRecord
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'title';

    private const int TITLE_MAX_LENGTH = 60;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => QuestionStatus::Open->value,
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'status' => QuestionStatus::class,
            'answer' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new question with the next question number.
     */
    public static function create(Actor $actor, CreateQuestionData $data): self
    {
        $label = trim($data->title);
        self::assertValidTitle($label);

        $question = new self();
        $question->actor_id = $actor->getKey();
        $question->number = NumberAllocator::of(self::class)->next();
        $question->title = $label;
        $question->context = $data->context;
        $question->save();
        $question->raise(new QuestionCreated($question->id, $question->number));

        return $question;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the question by the given values and raises its update event.
     */
    public function updateWith(UpdateQuestionData $data): void
    {
        if (! $data->title instanceof Optional) {
            $this->title = trim($data->title);
            self::assertValidTitle($this->title);
        }

        if (! $data->context instanceof Optional) {
            $this->context = $data->context;
        }

        if (! $data->status instanceof Optional) {
            $this->assertCanChangeTo($data->status);
            $this->assertAnsweredFor($data->status);
            $this->status = $data->status;
        }

        $this->save();
        $this->raise(new QuestionUpdated($this->id, $this->number));
    }

    /**
     * Gives the open question its answer, which ends it, and raises its answered event.
     */
    public function answer(AnswerQuestionData $data): void
    {
        $answer = trim($data->answer);
        $this->assertOpen();
        $this->assertSaysSomething($answer);

        $this->answer = new Some($answer);
        $this->status = QuestionStatus::Answered;
        $this->save();
        $this->raise(new QuestionAnswered($this->id, $this->number, $answer));
    }

    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new QuestionDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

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

    // ----------[ Asserts ]----------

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
     * Refuses an answer without a word in it.
     */
    private function assertSaysSomething(string $answer): void
    {
        if ($answer === '') {
            throw QuestionRefused::emptyAnswer($this->number);
        }
    }

    /**
     * Refuses the answered status for a question that has no answer.
     */
    private function assertAnsweredFor(QuestionStatus $status): void
    {
        $lacksAnswer = $status === QuestionStatus::Answered && $this->answer->isEmpty();

        if ($lacksAnswer) {
            throw QuestionRefused::withoutAnswer($this->number);
        }
    }

    /**
     * Refuses a title that is empty or too long.
     */
    private static function assertValidTitle(string $value): void
    {
        RequiredText::assertFits($value, self::TITLE_MAX_LENGTH, QuestionRefused::invalidTitle(...));
    }

    // ----------[ Internals ]----------

    /**
     * Orders the questions by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * The question's actions: deleting it.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return QuestionActionsData::from($this);
    }
}
