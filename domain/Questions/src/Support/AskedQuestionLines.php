<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\States\WakeLine;
use Domain\Questions\Data\QuestionChoiceData;
use Domain\Questions\Enums\QuestionAnswerer;
use Domain\Questions\Models\Question;
use Domain\Questions\Resources\QuestionResource;
use Spatie\LaravelData\DataCollection;

/**
 * The line that gives a parent the whole question an agent it started asked.
 */
final readonly class AskedQuestionLines
{
    /**
     * The line about the question while it is open; none otherwise.
     *
     * @param  ActorNameReader  $names
     * @param  string  $questionId
     * @return list<WakeLine>
     */
    public static function linesFor(ActorNameReader $names, string $questionId): array
    {
        foreach (Question::query()->open()->whereKey($questionId)->option() as $question) {
            return [self::lineFor($question->asResource(), $question->choices, $names->nameOf($question->actor_id))];
        }

        return [];
    }

    /**
     * The notice for an open question and its author.
     *
     * @param  QuestionResource  $question
     * @param  DataCollection<int, QuestionChoiceData>  $choices
     * @param  string  $name
     * @return WakeLine
     */
    public static function lineFor(QuestionResource $question, DataCollection $choices, string $name): WakeLine
    {
        $line = self::promptFor($question, $choices, $name);
        $record = RecordReference::to(Question::class, $question->id);

        return WakeLine::about($record, $line, new Some($question->actorId));
    }

    /**
     * The whole question as the parent reads it.
     *
     * @param  QuestionResource  $question
     * @param  DataCollection<int, QuestionChoiceData>  $choices
     * @param  string  $askerName
     * @return string
     */
    private static function promptFor(QuestionResource $question, DataCollection $choices, string $askerName): string
    {
        $prompt = $question->answerer === QuestionAnswerer::User ? 'asked_user_only' : 'asked';

        return __("questions.prompts.{$prompt}", [
            'name' => $askerName,
            'number' => $question->number,
            'title' => $question->title,
            'context' => self::promptOfContext($question, $choices),
            'question' => $question->id,
        ]);
    }

    /**
     * Why the question was put, with the answers it offers when it offers any.
     *
     * @param  QuestionResource  $question
     * @param  DataCollection<int, QuestionChoiceData>  $choices
     * @return string
     */
    private static function promptOfContext(QuestionResource $question, DataCollection $choices): string
    {
        $lines = [];

        foreach ($choices as $choice) {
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
