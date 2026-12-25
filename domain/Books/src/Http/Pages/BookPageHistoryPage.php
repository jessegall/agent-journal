<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Enums\Icon;
use App\Http\Layouts\Concerns\HasTextVersions;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Http\Layouts\BookPagePanelLayout;
use Domain\Books\Http\Requests\BookPageHistoryRequest;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The versions of a page of a book beside its newest text.
 */
#[TypeScript]
#[ChildScreen('history', 'books.pages.history', 'core.editor.history', Icon::Clock, 20)]
#[PageRequest(BookPageHistoryRequest::class)]
final class BookPageHistoryPage extends BookPagePanelLayout
{
    use HasTextVersions;

    #[Override]
    protected function openPanel(): BookPagePanel
    {
        return BookPagePanel::History;
    }
}
