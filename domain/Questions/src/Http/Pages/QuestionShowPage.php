<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Questions\Http\Layouts\QuestionsPageLayout;
use Domain\Questions\Http\Requests\QuestionRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One question beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/questions/{question}', 'questions.show')]
final class QuestionShowPage extends QuestionsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(QuestionRequest::class)]
    public QuestionRequest $request;

    #[RecordReader(QuestionRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
