<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Books\Commands\DeleteBookPage\DeleteBookPageCommand;
use Domain\Books\Models\BookPage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Deletes one page of a book.
 */
#[Name('book_pages_delete')]
#[Description('books.mcp.tools.book_pages_delete.description')]
#[Policy(BookPage::class, Authorize::Delete)]
final class DeleteBookPageTool extends CommandTool
{
    protected string $command = DeleteBookPageCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'page' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_delete.page.description'))
                ->required(),
        ];
    }
}
