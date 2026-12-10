<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Pages;

use Domain\Comments\Http\Layouts\CommentsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of comments alone.
 */
#[TypeScript]
final class CommentsIndexPage extends CommentsPageLayout {}
