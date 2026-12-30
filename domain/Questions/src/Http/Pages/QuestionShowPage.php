<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Questions\Data\QuestionAnswerData;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Http\Layouts\QuestionsPageLayout;
use Domain\Questions\Http\Requests\QuestionRequest;
use Domain\Questions\Http\Requests\QuestionShowRequest;
use Domain\Questions\Http\Resolvers\QuestionAnswerResolver;
use Domain\Questions\Models\Question;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One question beside the list, answered on the page itself. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/questions/{question}', 'questions.show')]
#[PageRequest(QuestionShowRequest::class)]
#[Policy(Question::class, Authorize::Read)]
final class QuestionShowPage extends QuestionsPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(QuestionRequest::class)]
    public QuestionRequest $request;

    #[RecordReader(QuestionRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * The question's own name, for the browser's tab.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->request->record()->title);
    }

    /**
     * Why it was put and its answer, read again after each event of a question.
     */
    #[DataResolver(QuestionAnswerResolver::class, reloadSignals: [QuestionEvent::class])]
    public LiveProp|QuestionAnswerData $question;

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
