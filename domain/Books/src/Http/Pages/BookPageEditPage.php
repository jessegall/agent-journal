<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorTextData;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Support\EditorTextReader;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Enums\BookPagePanel;
use Domain\Books\Http\Layouts\BookPagePanelLayout;
use Domain\Books\Http\Requests\BookPageEditRequest;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page of a book to write in, on the place where it is read.
 */
#[TypeScript]
#[ChildScreen('edit', 'books.pages.edit', 'books.page.edit', Icon::Edit, 30)]
#[PageRequest(BookPageEditRequest::class)]
final class BookPageEditPage extends BookPagePanelLayout
{
    #[Hidden, FromContainer(EditorTextReader::class)]
    public EditorTextReader $texts;

    /**
     * The text to write in, read again when somebody else changes it.
     */
    #[Computed]
    public LiveProp|EditorTextData $text {
        get => DataResolver::liveReadAt(
            $this->textOf(...),
            $this->reloadSignals(),
            RecordReference::of($this->request->record()),
        );
    }

    #[Override]
    protected function openPanel(): BookPagePanel
    {
        return BookPagePanel::Edit;
    }

    /**
     * The page as it is now, with where it is saved.
     */
    private function textOf(): EditorTextData
    {
        return $this->texts->newestOf($this->request->record(), new Some(UpdateBookPageCommand::class));
    }
}
