<?php

declare(strict_types=1);

namespace Domain\Questions\Models;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Records\Contracts\AuthoredModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Questions\Dtos\QuestionSummary;
use Domain\Questions\Enums\QuestionType;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Events\QuestionRequested;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Concerns\Api\QuestionRelationApi;
use Domain\Questions\Policies\QuestionPolicy;
use Domain\Questions\Resources\QuestionResource;
use Domain\Questions\Support\ShownQuestion;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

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
 * @property-read QuestionAnswerNotice|null $answerNotice
 * @property-read Inbox $inbox
 * @property-read Option<QuestionAnswerNotice> $notice
 * @property-read Project $project
 * @property-read RecordMetadata $record_metadata
 * @property-read ActorReference $sender
 * @property-read ShownQuestion $shown
 * @property-read QuestionSummary $summary
 * @property-read ActorReference $target
 *
 * @mixin \Eloquent
 */
#[UsePolicy(QuestionPolicy::class)]
final class Question extends JournalModel implements AuthoredModel, ProjectOwned, RootModel
{
    use Linkable;
    use ProjectMembership;
    use QuestionRelationApi;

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
        $this->assertAnswerable($answer);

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

    // ----------[ Getters ]----------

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
     * @return Attribute<Option<QuestionAnswerNotice>, never>
     */
    protected function notice(): Attribute
    {
        return Accessor::get(fn () => Option::fromValue($this->answerNotice));
    }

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

    // ----------[ Relations ]----------

    /**
     * @return HasOne<QuestionAnswerNotice, $this>
     */
    public function answerNotice(): HasOne
    {
        return $this->hasOne(QuestionAnswerNotice::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an answer by anyone but the target, a second answer, and a choice that is not one of the options.
     *
     * @throws QuestionRefused
     */
    private function assertAnswerable(string $answer): void
    {
        if ($this->isAnswered()) {
            throw QuestionRefused::alreadyAnswered($this->id);
        }

        if (! $this->acceptsAnswer($answer)) {
            throw QuestionRefused::notAnOption($this->id);
        }
    }

    // ----------[ Internals ]----------

    private function acceptsAnswer(string $answer): bool
    {
        return $this->type !== QuestionType::Choice || in_array($answer, $this->options, true);
    }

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

    // ----------[ Scopes ]----------

    /**
     * The questions the actor asked or was asked.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function involving(Builder $query, ActorReference $actor): void
    {
        $query->where(fn (Builder $either) => $either->sentBy($actor)->orWhere->targetedTo($actor));
    }

    /**
     * The questions the actor asked.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sentBy(Builder $query, ActorReference $sender): void
    {
        $query->where('sender_type', $sender->type)->where('sender_id', $sender->id);
    }

    /**
     * The questions asked in an inbox the actor is in.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function inInboxOf(Builder $query, ActorReference $member): void
    {
        $query->whereHas('inbox.activeMembers', static fn (Builder $members) => $members->ownedBy($member));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function targetedTo(Builder $query, ActorReference $recipient): void
    {
        $query->withTargetType($recipient->type)->ofTarget($recipient->id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withWaitingAnswer(Builder $query, ActorReference $recipient, int $limit): void
    {
        $waiting = $this->answerNotice()->getRelated()->newQuery()->undeliveredFor($recipient)
            ->reorder()->select(['question_id', 'created_at', 'id']);

        $query->joinSub($waiting, 'waiting_answers', 'waiting_answers.question_id', '=', 'questions.id')
            ->select('questions.*')->orderBy('waiting_answers.created_at')->orderBy('waiting_answers.id')->limit($limit);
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
    #[Scope, ResolverNarrowing]
    protected function unansweredNewestFirst(Builder $query): void
    {
        $query->whereNull('answered_at')->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * The rows of the given inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function forInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * The inbox the record belongs to.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }
}
