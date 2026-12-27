<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Layouts\Concerns\ListsTextVersions;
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
#[PageRequest(BookPageHistoryRequest::class)]
#[ChildScreen('history', 'books.pages.history', 'core.editor.history', Icon::Clock, 20)]
final class BookPageHistoryPage extends BookPagePanelLayout
{
    use ListsTextVersions;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function panel(): Option
    {
        return new Some(BookPagePanel::History);
    }
}
