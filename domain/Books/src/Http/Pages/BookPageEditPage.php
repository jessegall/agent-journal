<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorAddressData;
use App\Http\Data\EditorFieldsData;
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
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page of a book to write in, on the place where it is read.
 */
#[TypeScript]
#[PageRequest(BookPageEditRequest::class)]
#[ChildScreen('edit', 'books.pages.edit', 'books.page.edit', Icon::Edit, 30)]
final class BookPageEditPage extends BookPagePanelLayout
{
    #[Hidden, FromContainer(EditorTextReader::class)]
    public EditorTextReader $texts;

    /**
     * The text to write in, read again when somebody else changes it.
     */
    #[Computed]
    public LiveProp|EditorTextData $text {
        get => DataResolver::liveReadWithLateEvents($this->readText(...), $this->textEvents(...));
    }

    /**
     * What stands around the text and stays the same while it is written.
     */
    #[Computed]
    public ClosureLazy|EditorFieldsData $textFields {
        get => Lazy::closure(fn (): EditorFieldsData => $this->readText()->fields);
    }

    /**
     * Which text is written in and where it is saved.
     */
    #[Computed]
    public ClosureLazy|EditorAddressData $textAddress {
        get => Lazy::closure(fn (): EditorAddressData => $this->readText()->address());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function panel(): Option
    {
        return new Some(BookPagePanel::Edit);
    }

    /**
     * The text, which its values read once.
     */
    private function readText(): EditorTextData
    {
        return once($this->textOf(...));
    }

    /**
     * The page as it is now, with where it is saved.
     */
    private function textOf(): EditorTextData
    {
        return $this->texts->newestOf($this->request->record(), saveCommand: new Some(UpdateBookPageCommand::class));
    }
}
