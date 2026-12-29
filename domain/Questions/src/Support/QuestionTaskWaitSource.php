<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationOptionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Models\Question;
use Domain\Tasks\Contracts\TaskWaitSource;
use Domain\Tasks\Dto\TaskUserStep;
use Domain\Tasks\Dto\TaskWaitTarget;
use Domain\Tasks\TasksDomain;
use Override;

/**
 * Lets a task wait for the answer to a question.
 */
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class QuestionTaskWaitSource implements TaskWaitSource
{
    private const int CHOICES_LIMIT = 50;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function type(): string
    {
        return 'question';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(Actor $actor, string $subjectId): Option
    {
        return Question::query()->whereKey($subjectId)->visibleTo($actor)->option()->map(self::targetOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(Actor $actor): array
    {
        $options = [];

        foreach (Question::query()->visibleTo($actor)->open()->latest()->limit(self::CHOICES_LIMIT)->get() as $record) {
            $options[] = CreationOptionData::from([
                'value' => "question:{$record->id}",
                'label' => "{$record->number} {$record->title}",
            ]);
        }

        return $options;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function targets(array $subjectIds): array
    {
        return Question::query()->whereKey($subjectIds)->get()->keyBy('id')->map(self::targetOf(...))->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingForUser(): Option
    {
        return new Some(Question::query()->open()->select('id'));
    }

    /**
     * The question as what is waited for.
     */
    private static function targetOf(Question $question): TaskWaitTarget
    {
        $isOpen = $question->status->is(QuestionStatus::Open);
        $step = new TaskUserStep(__('questions.task_wait.answer'), $question->title);

        return new TaskWaitTarget(
            $question->id,
            __('questions.task_wait.line'),
            __('questions.task_wait.over', ['number' => $question->number]),
            ! $isOpen,
            new Some(route('questions.show', $question->id)),
            Option::when($isOpen, $step),
        );
    }
}
