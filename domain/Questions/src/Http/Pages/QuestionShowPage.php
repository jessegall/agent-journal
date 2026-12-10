<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Questions\Http\Layouts\QuestionsPageLayout;
use Domain\Questions\Models\Question;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One question beside the list. Opening it changes nothing.
 */
final class QuestionShowPage extends QuestionsPageLayout
{
    private const string STATUS_LABEL = 'Status';

    private const string ANSWER_LABEL = 'Answer';

    protected function selectedKey(Request $request): string|null
    {
        return $this->questionId($request);
    }

    protected function reader(Request $request): Option
    {
        $question = $this->questions->findOrFail($this->questionId($request));
        $reader = RecordReaderData::from([
            'title' => "Question {$question->number}",
            'subtitle' => $question->title,
            'fields' => $this->fieldsOf($question),
            'body' => $question->context,
            'sections' => [],
        ]);

        return Some::create($reader);
    }

    /**
     * The question's status, and its answer once it has one.
     *
     * @return list<ReaderFieldData>
     */
    private function fieldsOf(Question $question): array
    {
        $fields = [ReaderFieldData::from(['label' => self::STATUS_LABEL, 'value' => $question->status->value])];

        foreach ($question->answer as $answer) {
            $fields[] = ReaderFieldData::from(['label' => self::ANSWER_LABEL, 'value' => $answer]);
        }

        return $fields;
    }

    /**
     * The id of the question in the address.
     */
    private function questionId(Request $request): string
    {
        return (string) $request->route('question');
    }
}
