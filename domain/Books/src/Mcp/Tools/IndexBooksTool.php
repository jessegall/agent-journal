<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Engine\Records\Enums\OwnerGroup;
use App\Mcp\IndexTool;
use Domain\Books\Http\Filters\BookListFilter;
use Domain\Books\Models\Book;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Lists the books, each with how many of its pages are written.
 *
 * @extends IndexTool<Book>
 */
#[Name('books_index')]
#[Description('books.mcp.tools.books_index.description')]
final class IndexBooksTool extends IndexTool
{
    /**
     * {@inheritDoc}
     */
    protected bool $namesOwner = true;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function ownerGroups(): array
    {
        return OwnerGroup::WITHOUT_PROJECT;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(Request $request): Builder
    {
        return Book::query()->withPageCounts()->newestNumberFirst();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'title' => $record->title,
            'summary' => $record->summary,
            'type' => $record->type->value,
            'pages' => $record->pages_count,
            'writtenPages' => $record->written_pages_count,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterType(): string
    {
        return BookListFilter::class;
    }
}
