<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Questions\Http\Requests\QuestionRequest;

/**
 * The question the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class QuestionReaderResolver implements PageResolver
{
    private const string STATUS_LABEL = 'Status';

    private const string ANSWER_LABEL = 'Answer';

    public function __construct(private QuestionRequest $request) {}

    /**
     * The question's reader.
     */
    public function resolve(): RecordReaderData
    {
        $question = $this->request->question();

        return RecordReaderData::titled("Question {$question->number}")
            ->withSubtitle($question->title)
            ->withField(self::STATUS_LABEL, $question->status->value)
            ->withFieldWhenSet(self::ANSWER_LABEL, $question->answer)
            ->withBody($question->context);
    }
}
