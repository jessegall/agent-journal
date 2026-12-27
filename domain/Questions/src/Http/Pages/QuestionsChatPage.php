<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Questions\Http\Requests\ChatQuestionsRequest;
use Domain\Questions\Models\Question;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the questions put in it listed in the panel beside it.
 */
#[TypeScript]
#[ListsRecords(Question::class, 'questions.show')]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildScreen('questions', 'chats.questions', 'questions.panel.label', Icon::Speech, 80)]
#[EmptyNotice('questions.panel.empty_notice.title', 'questions.panel.empty_notice.text')]
#[PageRequest(ChatQuestionsRequest::class)]
final class QuestionsChatPage extends ChatRecordsPanelPageLayout {}
