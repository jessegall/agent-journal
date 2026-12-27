<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\EditorTextData;
use App\Http\Layouts\Concerns\ListsTextVersions;
use App\Http\Layouts\Concerns\ShowsTextVersion;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\SharedTab;
use App\Http\Support\EditorTextReader;
use Domain\Books\Commands\RestoreBookPage\RestoreBookPageCommand;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Http\Layouts\BookPagePanelLayout;
use Domain\Books\Http\Requests\BookPageRevisionRequest;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An earlier version of a page of a book, read in the place of its newest text, with the history beside it.
 */
#[TypeScript]
#[SharedTab(BookPageHistoryPage::class)]
#[PageRequest(BookPageRevisionRequest::class)]
#[ChildAddress('revisions/{revision}', 'books.pages.revision')]
final class BookPageRevisionPage extends BookPagePanelLayout
{
    use ListsTextVersions;
    use ShowsTextVersion;

    #[Hidden, FromContainer(EditorTextReader::class)]
    public EditorTextReader $texts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function panel(): Option
    {
        return new Some(BookPagePanel::History);
    }

    /**
     * The page as it was in the version the address names.
     */
    private function textOf(): EditorTextData
    {
        return $this->texts->versionOf(
            $this->request->record(),
            $this->request->revision(),
            RestoreBookPageCommand::class,
        );
    }
}
