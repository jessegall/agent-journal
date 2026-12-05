<?php

declare(strict_types=1);

namespace Domain\Questions\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\AuthoredModel;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectMembership;
use Carbon\CarbonImmutable;
use Domain\Questions\Dtos\QuestionSummary;
use Domain\Questions\Enums\QuestionType;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Events\QuestionRequested;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Resources\QuestionResource;
use Domain\Questions\Support\ShownQuestion;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @property string $id
 * @property string $project_id
 * @property string $inbox_id
 * @property string $sender_type
 * @property string $sender_id
 * @property string $target_type
 * @property string $target_id
 * @property string $text
 * @property QuestionType $type
 * @property list<string> $options
 * @property string|null $answer
 * @property CarbonImmutable|null $answered_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read mixed $sender
 * @property-read mixed $shown
 * @property-read mixed $summary
 * @property-read mixed $target
 *
 * @mixin \Eloquent
 */
final class Question extends JournalModel implements AuthoredModel, ProjectOwned, ReadableModel
{
    use BoundedReads;
    use Linkable;
    use ProjectMembership;

    /**
     * @return array<string, string>
     *
     * @column options list<string>
     */
    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'options' => 'array',
            'answered_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A question of the asker's project.
     *
     * @param  list<string>  $options
     */
    public static function create(
        ProjectOwner $owner,
        string $inboxId,
        ActorReference $sender,
        ActorReference $target,
        string $text,
        QuestionType $type,
        array $options,
    ): self {
        $question = new self();
        $question->setRequest($owner, $inboxId, $sender, $target, $text, $type, $options);
        $question->saveAndAssert();

        $question->raise(new QuestionRequested($question->id, $inboxId, $sender, $target));

        return $question;
    }

    // ----------[ Mutations ]----------

    /**
     * Saves the target's answer on this locked row; a second answer or a choice outside the options is refused.
     *
     * @throws QuestionRefused
     */
    public function answer(ActorReference $answeredBy, string $answer, CarbonImmutable $at): void
    {
        $this->assertAnswerable($answeredBy, $answer);

        $this->answer = $answer;
        $this->answered_at = $at;
        $this->save();

        $this->raise(new QuestionAnswered($this->id, $this->inbox_id, $answeredBy));
    }

    // ----------[ Predicates ]----------

    public function isAnswered(): bool
    {
        return $this->answered_at !== null;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): QuestionResource
    {
        return QuestionResource::from($this);
    }

    public function author(): ActorReference
    {
        return $this->sender;
    }

    // ----------[ Accessors ]----------

    /**
     * The question as another domain shows it: its first line and its inbox.
     *
     * @return Attribute<QuestionSummary, never>
     */
    protected function summary(): Attribute
    {
        return Accessor::get(function () {
            $firstLine = strtok($this->text, "\n");

            if ($firstLine === false) {
                return new QuestionSummary($this->id, $this->text, $this->inbox_id, $this->project_id);
            }

            return new QuestionSummary($this->id, $firstLine, $this->inbox_id, $this->project_id);
        });
    }

    /**
     * The question as an agent or a page reads it, with its answer once it has one.
     *
     * @return Attribute<ShownQuestion, never>
     */
    protected function shown(): Attribute
    {
        return Accessor::get(fn () => new ShownQuestion(
            $this->id,
            $this->inbox_id,
            $this->sender_type,
            $this->sender_id,
            $this->target_type,
            $this->target_id,
            $this->text,
            $this->type->value,
            $this->options,
            $this->answer,
            $this->answered_at?->toIso8601String(),
            $this->created_at->toIso8601String(),
        ));
    }

    /**
     * @return Attribute<ActorReference, never>
     */
    protected function sender(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->sender_type, $this->sender_id));
    }

    /**
     * @return Attribute<ActorReference, never>
     */
    protected function target(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->target_type, $this->target_id));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an answer by anyone but the target, a second answer, and a choice that is not one of the options.
     *
     * @throws QuestionRefused
     */
    private function assertAnswerable(ActorReference $answeredBy, string $answer): void
    {
        if (! $this->target->isSameAs($answeredBy)) {
            throw QuestionRefused::notTheTarget($this->id);
        }

        if ($this->isAnswered()) {
            throw QuestionRefused::alreadyAnswered($this->id);
        }

        if ($this->type === QuestionType::Choice && ! in_array($answer, $this->options, true)) {
            throw QuestionRefused::notAnOption($this->id);
        }
    }

    // ----------[ Internals ]----------

    /**
     * @param  list<string>  $options
     */
    private function setRequest(
        ProjectOwner $owner,
        string $inboxId,
        ActorReference $sender,
        ActorReference $target,
        string $text,
        QuestionType $type,
        array $options,
    ): void {
        $this->project_id = $owner->projectId();
        $this->inbox_id = $inboxId;
        $this->sender_type = $sender->type;
        $this->sender_id = $sender->id;
        $this->target_type = $target->type;
        $this->target_id = $target->id;
        $this->text = $text;
        $this->type = $type;
        $this->options = $options;
    }

    // ----------[ Queries ]----------

    public static function findLockedById(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    /**
     * The rows of the given target.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofTarget(Builder $query, string $targetId): void
    {
        $query->where('target_id', $targetId);
    }

    /**
     * The rows of the given target type.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTargetType(Builder $query, string $targetType): void
    {
        $query->where('target_type', $targetType);
    }

    /**
     * The questions nobody has answered yet, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unansweredNewestFirst(Builder $query): void
    {
        $query->whereNull('answered_at')->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * The rows of the given inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }
}
