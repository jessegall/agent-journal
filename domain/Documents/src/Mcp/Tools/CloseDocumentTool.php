<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use Domain\Documents\Commands\CloseDocument\CloseDocumentCommand;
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
#[Name('documents_close')]
#[DispatchesCommand(CloseDocumentCommand::class)]
#[Description('Close an edit and publish a revision if its text changed.')]
final class CloseDocumentTool extends JournalWriteTool
{
    use PublicationArguments;

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'doc_id' => $this->referenceSchema($schema),
            'edit_id' => $schema->string()->max(64)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): CloseDocumentCommand
    {
        return new CloseDocumentCommand($this->target($arguments));
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $publication = $replied->get();

        return ToolResult::succeeded([
            'revision' => $publication->revisionNumber,
            'published' => $publication->isPublished,
        ]);
    }
}
