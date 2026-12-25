<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Http\Layouts\BookPagePanelLayout;
use Domain\Books\Http\Requests\BookPageCommentsRequest;
use Domain\Comments\CommentsDomain;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page of a book with the comments on it.
 */
#[TypeScript]
#[RequiresOptionalDomain(CommentsDomain::class)]
#[ChildScreen('comments', 'books.pages.comments', 'core.editor.comments', Icon::Speech, 10)]
#[PageRequest(BookPageCommentsRequest::class)]
final class BookPageCommentsPage extends BookPagePanelLayout
{
    #[Override]
    protected function openPanel(): BookPagePanel
    {
        return BookPagePanel::Comments;
    }
}
