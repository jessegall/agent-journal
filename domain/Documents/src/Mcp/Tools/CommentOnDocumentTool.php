<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use Domain\Documents\Commands\CommentOnDocument\CommentOnDocumentCommand;
use Domain\Documents\Support\Mcp\Concerns\PublicationArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('documents_comment')]
#[DispatchesCommand(CommentOnDocumentCommand::class)]
#[Description('Add an attributed comment to a document.')]
final class CommentOnDocumentTool extends JournalWriteTool
{
    use PublicationArguments;

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'doc_id' => $this->referenceSchema($schema),
            'body' => $schema->string()->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): CommentOnDocumentCommand
    {
        return new CommentOnDocumentCommand($arguments->recordReferenceText('doc_id'), $arguments->text('body'));
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $commentId = $replied->get();

        return ToolResult::succeeded(['comment_id' => $commentId]);
    }
}
