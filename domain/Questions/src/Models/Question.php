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
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Events\QuestionDeleted;
use Domain\Questions\Events\QuestionUpdated;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Resources\QuestionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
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
 * @method static \App\Engine\Domains\ModelQuery<static> withId(string $id)
 * @method static \App\Engine\Domains\ModelQuery<static> withIds(list<string> $ids)
 *
 * @mixin \Eloquent
 */
#[Table('questions')]
final class Question extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'title';

    private const int TITLE_MAX_LENGTH = 60;

    private const string READER_STATUS = 'Status';

    private const string READER_ANSWER = 'Answer';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => QuestionStatus::Open->value,
    ];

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

        if (! $data->answer instanceof Optional) {
            $this->answer = new Some($data->answer);
        }

        if (! $data->status instanceof Optional) {
            $this->assertMayChangeTo($data->status);
            $this->status = $data->status;
        }

        $this->save();
        $this->raise(new QuestionUpdated($this->id, $this->number));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new QuestionDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): QuestionResource
    {
        return QuestionResource::from($this);
    }

    /**
     * The question with its status, its answer once it has one, and its context.
     */
    public function toRecordReader(): RecordReaderData
    {
        return RecordReaderData::titled("Question {$this->number}")
            ->withSubtitle($this->title)
            ->withField(self::READER_STATUS, $this->status->value)
            ->withFieldWhenSet(self::READER_ANSWER, $this->answer)
            ->withBody($this->context);
    }

    /**
     * The question as an item of the questions list.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('questions.show', $this->id);
        $label = "#{$this->number} {$this->title}";

        return ListPageItemData::of($this->id, $label, Icon::Speech, $href)
            ->withLine($this->status->value);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of status when the question has ended.
     */
    private function assertMayChangeTo(QuestionStatus $status): void
    {
        $this->status->assertMayChangeTo($status, fn () => QuestionRefused::ended($this->number, $status->value));
    }

    /**
     * Refuses a title that is empty or too long.
     */
    private static function assertValidTitle(string $value): void
    {
        RequiredText::assertFits($value, self::TITLE_MAX_LENGTH, QuestionRefused::invalidTitle(...));
    }

    // ----------[ Internals ]----------

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the questions with the ids.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function withIds(Builder $query, array $ids): void
    {
        $query->whereKey($ids);
    }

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
}
