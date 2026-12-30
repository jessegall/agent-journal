<?php

declare(strict_types=1);

namespace Domain\Questions\Jobs;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Questions\Data\QuestionChoiceData;
use Domain\Questions\Models\Question;
use Domain\Questions\Support\ChildQuestionAccess;

/**
 * Gives the parent of the agent that asked a question the whole question, also when the parent is idle.
 */
final readonly class HandQuestionToParent implements Job
{
    public function __construct(public string $questionId, public string $parentActorId) {}

    /**
     * Gives the notice of the question while it is open; a newer notice of it replaces one not shown yet.
     */
    public function handle(AgentsApi $agents, ActorNameReader $names, ChildQuestionAccess $access): void
    {
        if (! $access->isOpenTo($this->parentActorId)) {
            return;
        }

        foreach (Question::query()->open()->whereKey($this->questionId)->option() as $question) {
            $line = self::promptFor($question, $names->nameOf($question->actor_id));

            $record = RecordReference::to(Question::class, $question->id);

            $agents->startWithRecord($this->parentActorId, $record, $line);
        }
    }

    /**
     * The whole question as the parent reads it.
     */
    private static function promptFor(Question $question, string $askerName): string
    {
        return __('questions.prompts.asked', [
            'name' => $askerName,
            'number' => $question->number,
            'title' => $question->title,
            'context' => self::promptOfContext($question),
            'question' => $question->id,
        ]);
    }

    /**
     * Why the question was put, with the answers it offers when it offers any.
     */
    private static function promptOfContext(Question $question): string
    {
        $lines = [];

        foreach ($question->choices as $choice) {
            $lines[] = self::lineOf($choice);
        }

        if ($lines === []) {
            return $question->context;
        }

        $choices = __('questions.prompts.choices', ['choices' => implode("\n", $lines)]);

        return $question->context.$choices;
    }

    /**
     * One answer the question offers, with what choosing it means.
     */
    private static function lineOf(QuestionChoiceData $choice): string
    {
        foreach ($choice->note as $note) {
            return "- {$choice->label}: {$note}";
        }

        return "- {$choice->label}";
    }
}
