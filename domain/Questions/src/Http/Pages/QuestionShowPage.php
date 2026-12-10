<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Questions\Http\Layouts\QuestionsPageLayout;
use Domain\Questions\Http\Requests\QuestionRequest;
use Domain\Questions\Http\Resolvers\QuestionReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One question beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class QuestionShowPage extends QuestionsPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(QuestionRequest::class)]
    public QuestionRequest $request;

    #[DataResolver(QuestionReaderResolver::class)]
    public RecordReaderData $reader;
}
