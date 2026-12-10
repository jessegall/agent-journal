<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use Domain\Questions\Http\Layouts\QuestionsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of questions alone.
 */
#[TypeScript]
final class QuestionsIndexPage extends QuestionsPageLayout {}
