<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Domain\Questions\Data\QuestionAnswerData;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Http\Requests\ChatQuestionShowRequest;
use Domain\Questions\Http\Resolvers\QuestionAnswerResolver;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a question put in it read and answered in the panel beside it.
 */
#[TypeScript]
#[SharedTab(QuestionsChatPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/panel/ChatQuestionPanel')]
#[ChildAddress('questions/{record}', 'chats.questions.show')]
#[PageRequest(ChatQuestionShowRequest::class)]
final class ChatQuestionPage extends ChatRecordPanelPageLayout
{
    /**
     * Why it was put and its answer, read again after each event of a question.
     */
    #[DataResolver(QuestionAnswerResolver::class, reloadSignals: [QuestionEvent::class])]
    public LiveProp|QuestionAnswerData $question;
}
