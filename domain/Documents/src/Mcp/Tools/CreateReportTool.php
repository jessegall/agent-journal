<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Bus\Attributes\Dispatches;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use App\Mcp\Tools\JournalWriteTool;
use App\Projects\Contracts\ProjectDestination;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Support\Mcp\Concerns\PublicationArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\None;

#[IsIdempotent]
#[IsDestructive(false)]
#[Name('reports_create')]
#[Dispatches(CreateReportCommand::class)]
#[Description('File a report from text or one sealed upload.')]
#[VisibleToProfiles(DiscoveryProfile::Agent, DiscoveryProfile::WritingSubagent, DiscoveryProfile::ReadOnlySubagent)]
final class CreateReportTool extends JournalWriteTool
{
    use PublicationArguments;

    public function __construct(private readonly ProjectDestination $destination) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return $this->newPublicationSchema($schema);
    }

    protected function command(ToolArguments $arguments): CreateReportCommand
    {
        $title = $arguments->text('title');
        $abstract = $arguments->text('abstract');
        $body = $arguments->optionalText('body');

        $projectId = $this->projectId();
        $relatedRecords = $this->sources($arguments);
        $uploadId = $arguments->optionalUlid('upload_id');

        return new CreateReportCommand(
            $title,
            $abstract,
            $body,
            $projectId,
            $relatedRecords,
            $uploadId,
        );
    }

    protected function present(mixed $createdReport): ToolResult
    {
        return ToolResult::succeeded(['report_id' => $createdReport->number, 'record_id' => $createdReport->id]);
    }

    /**
     * The calling agent's project, which the report belongs to.
     */
    private function projectId(): string
    {
        return $this->destination->projectFor(None::create());
    }
}
