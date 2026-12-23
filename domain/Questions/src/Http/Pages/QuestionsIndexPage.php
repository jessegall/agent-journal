<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Questions\Http\Layouts\QuestionsPageLayout;
use Domain\Questions\Http\Requests\QuestionIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of questions alone.
 */
#[TypeScript]
#[Route('/questions', 'questions.index')]
#[PageRequest(QuestionIndexRequest::class)]
final class QuestionsIndexPage extends QuestionsPageLayout {}
