<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Comments\Http\Layouts\CommentsPageLayout;
use Domain\Comments\Http\Requests\CommentIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of comments alone.
 */
#[TypeScript]
#[Route('/comments', 'comments.index')]
#[PageRequest(CommentIndexRequest::class)]
final class CommentsIndexPage extends CommentsPageLayout {}
