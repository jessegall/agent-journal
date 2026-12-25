<?php

declare(strict_types=1);

namespace Domain\Books\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Books\Commands\ReadBook\ReadBookCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives an agent the contents of a book, without the text of its pages.
 */
#[Name('books_read')]
#[Description('books.mcp.tools.books_read.description')]
final class ReadBookTool extends CommandTool
{
    protected string $command = ReadBookCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'book' => $schema->string()
                ->description(__('books.mcp.tools.books_read.book.description'))
                ->required(),
        ];
    }
}
