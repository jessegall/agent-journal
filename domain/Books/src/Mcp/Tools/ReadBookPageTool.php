<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Books\Commands\ReadBookPage\ReadBookPageCommand;
use Domain\Books\Enums\BookPageScope;
use Domain\Books\Models\BookPage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives an agent one page of a book, or the list of its revisions.
 */
#[Name('book_pages_read')]
#[Description('books.mcp.tools.book_pages_read.description')]
#[Policy(BookPage::class, Authorize::Read)]
final class ReadBookPageTool extends CommandTool
{
    protected string $command = ReadBookPageCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'page' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_read.page.description'))
                ->required(),
            'scope' => $schema->string()
                ->enum(BookPageScope::class)
                ->description(__('books.mcp.tools.book_pages_read.scope.description')),
            'revision' => $schema->integer()
                ->description(__('books.mcp.tools.book_pages_read.revision.description')),
        ];
    }
}
