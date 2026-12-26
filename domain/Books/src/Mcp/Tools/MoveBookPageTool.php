<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Books\Commands\MoveBookPage\MoveBookPageCommand;
use Domain\Books\Models\Book;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Puts a page at another place in its book.
 */
#[RequiresSkill('books')]
#[Name('book_pages_move')]
#[Policy(Book::class, Authorize::Update)]
#[UseWords('books.mcp.tools.book_pages_move.done')]
#[Description('books.mcp.tools.book_pages_move.description')]
final class MoveBookPageTool extends CommandTool
{
    protected string $command = MoveBookPageCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'book' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_move.book.description'))
                ->required(),
            'page' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_move.page.description'))
                ->required(),
            'chapter' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_move.chapter.description')),
            'previous' => $schema->string()
                ->description(__('books.mcp.tools.book_pages_move.previous.description')),
        ];
    }
}
