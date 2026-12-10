<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use Domain\Documents\Commands\CloseReport\CloseReportCommand;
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
#[Name('reports_close')]
#[DispatchesCommand(CloseReportCommand::class)]
#[Description('Close a report with a reason, preserving the findings.')]
final class CloseReportTool extends JournalWriteTool
{
    use PublicationArguments;

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'report_id' => $this->referenceSchema($schema),
            'reason' => $schema->string()->max(2000)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): CloseReportCommand
    {
        return new CloseReportCommand($arguments->recordReferenceText('report_id'), $arguments->text('reason'));
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded([]);
    }
}
