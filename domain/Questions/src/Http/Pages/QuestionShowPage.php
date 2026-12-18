<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\PageComponentData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Questions\Data\QuestionCardData;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Http\Layouts\QuestionsPageLayout;
use Domain\Questions\Http\Requests\QuestionRequest;
use Domain\Questions\Http\Resolvers\QuestionCardResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One question beside the list, answered on the page as on its card in the chat. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/questions/{question}', 'questions.show')]
final class QuestionShowPage extends QuestionsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(QuestionRequest::class)]
    public QuestionRequest $request;

    #[RecordReader(QuestionRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * The question's card, which answers it, read again after each event of a question.
     */
    #[DataResolver(QuestionCardResolver::class, invalidatedBy: [QuestionEvent::class])]
    public LiveProp|QuestionCardData $card;

    /**
     * The question's own reader, with the field that answers it below its title.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/QuestionReader');
    }
}
