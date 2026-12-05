<?php

declare(strict_types=1);

namespace Domain\Questions\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Questions\Events\QuestionAnswerNoticeDelivered;
use Domain\Questions\Events\QuestionAnswerNoticeWritten;
use Domain\Questions\Events\QuestionAnswerRead;
use Domain\Questions\Resources\QuestionAnswerNoticeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $question_id
 * @property string $recipient_type
 * @property string $recipient_id
 * @property CarbonImmutable|null $delivered_at
 * @property CarbonImmutable|null $read_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read mixed $delivery_key
 * @property-read Question $question
 *
 * @mixin \Eloquent
 */
final class QuestionAnswerNotice extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivered_at' => 'immutable_datetime',
            'read_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(Question $question, ActorReference $recipient): self
    {
        $existing = self::findOfQuestion($question);

        if ($existing !== null) {
            return $existing;
        }

        $notice = new self();
        $notice->setQuestion($question, $recipient);
        $notice->saveAndAssert();
        $notice->raise(new QuestionAnswerNoticeWritten($notice->id, $question->id, $recipient));

        return $notice;
    }

    // ----------[ Mutations ]----------

    /**
     * The notice of the answer reached its asker at the time given.
     */
    public function markDelivered(CarbonImmutable $at): void
    {
        $this->delivered_at = $at;
        $this->save();

        $this->raise(new QuestionAnswerNoticeDelivered($this->id, $this->question_id));
    }

    /**
     * The asker read the answered question: only then does the answer count as reached, and only once.
     */
    public function markRead(CarbonImmutable $at): void
    {
        if ($this->read_at !== null) {
            return;
        }

        $this->read_at = $at;
        $this->saveAndAssert();
        $this->raise(new QuestionAnswerRead($this->id, $this->question_id));
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): QuestionAnswerNoticeResource
    {
        return QuestionAnswerNoticeResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The key a delivery of this notice is sent under, the same on every retry.
     *
     * @return Attribute<non-falsy-string, never>
     */
    protected function deliveryKey(): Attribute
    {
        return Accessor::get(fn () => "question-answer:{$this->question_id}");
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    // ----------[ Internals ]----------

    private function setQuestion(Question $question, ActorReference $recipient): void
    {
        $this->question_id = $question->id;
        $this->recipient_type = $recipient->type;
        $this->recipient_id = $recipient->id;
    }

    // ----------[ Queries ]----------

    /**
     * The question's answer notice; none before it.
     */
    public static function findOfQuestion(Question $question): self|null
    {
        return self::query()->ofQuestion($question->id)->first();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofQuestion(Builder $query, string $questionId): void
    {
        $query->where('question_id', $questionId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function undeliveredFor(Builder $query, ActorReference $recipient): void
    {
        $query->where(
            'recipient_type',
            $recipient->type,
        )->where('recipient_id', $recipient->id)->whereNull('delivered_at')->orderBy('created_at')->orderBy('id');
    }
}
