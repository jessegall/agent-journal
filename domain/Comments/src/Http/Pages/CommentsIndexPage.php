<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Comments\Http\Layouts\CommentsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of comments alone.
 */
#[TypeScript]
#[Route('/comments', 'comments.index')]
final class CommentsIndexPage extends CommentsPageLayout {}
