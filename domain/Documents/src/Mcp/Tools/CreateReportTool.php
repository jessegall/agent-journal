<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Concerns\CreatesInSelectedProject;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use App\Projects\Contracts\ProjectDestination;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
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
#[Name('reports_create')]
#[DispatchesCommand(CreateReportCommand::class)]
#[Description('File a report from text or one sealed upload.')]
final class CreateReportTool extends JournalWriteTool
{
    use CreatesInSelectedProject;
    use PublicationArguments;

    public function __construct(private readonly ProjectDestination $destination) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return $this->newPublicationSchema($schema);
    }

    protected function command(ToolArgumentSet $arguments): CreateReportCommand
    {
        $title = $arguments->text('title');
        $abstract = $arguments->text('abstract');
        $body = $arguments->optionalString('body');

        $projectId = $this->selectedProject();
        $relatedRecords = $this->sources($arguments);
        $uploadId = $arguments->optionalUlid('upload_id');

        return new CreateReportCommand(
            title: $title,
            abstract: $abstract,
            body: $body,
            projectId: $projectId,
            relatedRecords: $relatedRecords,
            uploadId: $uploadId,
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $createdReport = $replied->get();

        return ToolResult::succeeded(['report_id' => $createdReport->number, 'record_id' => $createdReport->id]);
    }

    /**
     * The calling agent's project, which the report belongs to.
     */
}
