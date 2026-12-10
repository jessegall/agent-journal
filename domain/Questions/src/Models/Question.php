<?php

declare(strict_types=1);

namespace Domain\Questions\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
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
use Spatie\LaravelData\Optional;

/**
 * A choice only the user can make, asked with its context and answered once. The root of the Questions domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property string $context
 * @property string $answer
 * @property QuestionStatus $status
 */
#[Table('questions')]
final class Question extends RootModel
{
    private const int TITLE_MAX_LENGTH = 60;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'answer' => '',
        'status' => QuestionStatus::Open->value,
    ];

    protected function casts(): array
    {
        return ['status' => QuestionStatus::class];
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
        $question->number = self::nextNumber();
        $question->title = $label;
        $question->context = $data->context;
        $question->save();
        $question->raise(new QuestionCreated($question->id, $question->number));

        return $question;
    }

    // ----------[ Mutations ]----------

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
            $this->answer = $data->answer;
        }

        if (! $data->status instanceof Optional) {
            $this->assertMayMoveTo($data->status);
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

    // ----------[ Answers ]----------

    public function asResource(): QuestionResource
    {
        return new QuestionResource(
            $this->id,
            $this->actor_id,
            $this->number,
            $this->title,
            $this->context,
            $this->answer,
            $this->status,
        );
    }

    // ----------[ Rules ]----------

    private function assertMayMoveTo(QuestionStatus $status): void
    {
        if ($this->status->isEnded() && $status !== $this->status) {
            throw QuestionRefused::ended($this->number, $status->value);
        }
    }

    private static function assertValidTitle(string $value): void
    {
        if ($value === '' || mb_strlen($value) > self::TITLE_MAX_LENGTH) {
            throw QuestionRefused::invalidTitle($value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The next value of the question sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('questions_number_seq') as number");

        return (int) $next->number;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('title', '%'.$words.'%');
    }
}
