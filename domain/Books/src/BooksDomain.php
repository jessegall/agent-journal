<?php

declare(strict_types=1);

namespace Domain\Books;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Enums\Icon;
use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Commands\CreateBookChapter\CreateBookChapterCommand;
use Domain\Books\Commands\CreateBookPage\CreateBookPageCommand;
use Domain\Books\Commands\DeleteBook\DeleteBookCommand;
use Domain\Books\Commands\DeleteBookChapter\DeleteBookChapterCommand;
use Domain\Books\Commands\DeleteBookPage\DeleteBookPageCommand;
use Domain\Books\Commands\MarkBookPageRead\MarkBookPageReadCommand;
use Domain\Books\Commands\MoveBookChapter\MoveBookChapterCommand;
use Domain\Books\Commands\MoveBookPage\MoveBookPageCommand;
use Domain\Books\Commands\MoveBooksOfProject\MoveBooksOfProjectCommand;
use Domain\Books\Commands\PutBackBookChapter\PutBackBookChapterCommand;
use Domain\Books\Commands\PutBackBookPage\PutBackBookPageCommand;
use Domain\Books\Commands\ReadBook\ReadBookCommand;
use Domain\Books\Commands\ReadBookPage\ReadBookPageCommand;
use Domain\Books\Commands\RestoreBookPage\RestoreBookPageCommand;
use Domain\Books\Commands\UpdateBook\UpdateBookCommand;
use Domain\Books\Commands\UpdateBookChapter\UpdateBookChapterCommand;
use Domain\Books\Commands\UpdateBookPage\UpdateBookPageCommand;
use Domain\Books\Http\BookCard;
use Domain\Books\Http\BookPageNameSource;
use Domain\Books\Http\PageQuestionOffer;
use Domain\Books\Http\Pages\BookNewPage;
use Domain\Books\Http\Pages\BookPageCommentsPage;
use Domain\Books\Http\Pages\BookPageEditPage;
use Domain\Books\Http\Pages\BookPageHistoryPage;
use Domain\Books\Http\Pages\BookPageRevisionPage;
use Domain\Books\Http\Pages\BookPageShowPage;
use Domain\Books\Http\Pages\BookShowPage;
use Domain\Books\Http\Pages\BooksIndexPage;
use Domain\Books\Http\WriterChatFinder;
use Domain\Books\Listeners\JoinBooksOfLinkedProject;
use Domain\Books\Marks\CreatedBookMark;
use Domain\Books\Mcp\Tools\CreateBookChapterTool;
use Domain\Books\Mcp\Tools\CreateBookPageTool;
use Domain\Books\Mcp\Tools\CreateBookTool;
use Domain\Books\Mcp\Tools\DeleteBookChapterTool;
use Domain\Books\Mcp\Tools\DeleteBookPageTool;
use Domain\Books\Mcp\Tools\DeleteBookTool;
use Domain\Books\Mcp\Tools\IndexBooksTool;
use Domain\Books\Mcp\Tools\MoveBookChapterTool;
use Domain\Books\Mcp\Tools\MoveBookPageTool;
use Domain\Books\Mcp\Tools\ReadBookPageTool;
use Domain\Books\Mcp\Tools\ReadBookTool;
use Domain\Books\Mcp\Tools\UpdateBookChapterTool;
use Domain\Books\Mcp\Tools\UpdateBookPageTool;
use Domain\Books\Mcp\Tools\UpdateBookTool;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * The Books domain: texts in chapters and pages that a user and an agent write together, such as a design or a manual.
 */
#[Registers(
    models: [
        'book' => Book::class,
        'book_page' => BookPage::class,
    ],
    commands: [
        CreateBookCommand::class,
        UpdateBookCommand::class,
        ReadBookCommand::class,
        DeleteBookCommand::class,
        MoveBooksOfProjectCommand::class,
        CreateBookChapterCommand::class,
        UpdateBookChapterCommand::class,
        MoveBookChapterCommand::class,
        DeleteBookChapterCommand::class,
        PutBackBookChapterCommand::class,
        CreateBookPageCommand::class,
        UpdateBookPageCommand::class,
        ReadBookPageCommand::class,
        RestoreBookPageCommand::class,
        MarkBookPageReadCommand::class,
        MoveBookPageCommand::class,
        DeleteBookPageCommand::class,
        PutBackBookPageCommand::class,
    ],
    tools: [
        IndexBooksTool::class,
        CreateBookTool::class,
        ReadBookTool::class,
        UpdateBookTool::class,
        DeleteBookTool::class,
        CreateBookChapterTool::class,
        UpdateBookChapterTool::class,
        MoveBookChapterTool::class,
        DeleteBookChapterTool::class,
        CreateBookPageTool::class,
        ReadBookPageTool::class,
        UpdateBookPageTool::class,
        MoveBookPageTool::class,
        DeleteBookPageTool::class,
    ],
    extensions: [
        BookCard::class,
        BookPageNameSource::class,
        CreatedBookMark::class,
        WriterChatFinder::class,
        PageQuestionOffer::class,
    ],
    pages: [
        BooksIndexPage::class,
        BookNewPage::class,
        BookShowPage::class,
        BookPageShowPage::class,
        BookPageCommentsPage::class,
        BookPageHistoryPage::class,
        BookPageRevisionPage::class,
        BookPageEditPage::class,
    ],
)]
final readonly class BooksDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('books.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('books.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class, InboxesDomain::class, ProjectsDomain::class],
            optional: [ChatDomain::class, CommentsDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [ProjectFolderLinked::class => [JoinBooksOfLinkedProject::class]];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'books.index',
                __('books.domain.title'),
                Icon::Books,
                section: NavigationSection::Knowledge,
                position: 22,
                words: [__('books.navigation.words')],
            ),
        );
    }
}
