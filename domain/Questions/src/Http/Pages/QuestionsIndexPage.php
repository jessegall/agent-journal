<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Questions\Http\Layouts\QuestionsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of questions alone.
 */
#[TypeScript]
#[Route('/questions', 'questions.index')]
final class QuestionsIndexPage extends QuestionsPageLayout {}
