<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Engine\Options\Some;
use App\Engine\Options\Option;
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
#[PageRequest(BookPageCommentsRequest::class)]
#[RequiresOptionalDomain(CommentsDomain::class)]
#[ChildScreen('comments', 'books.pages.comments', 'core.editor.comments', Icon::Speech, 10)]
final class BookPageCommentsPage extends BookPagePanelLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function panel(): Option
    {
        return new Some(BookPagePanel::Comments);
    }
}
