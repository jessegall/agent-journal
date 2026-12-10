<?php

declare(strict_types=1);

namespace Domain\Reporting\Mcp\Tools;

use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalReadTool;
use Domain\Reporting\Support\Mcp\ReporterChangesReadResult;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * @deprecated
 */
#[IsReadOnly]
#[Name(ReporterChangesReadResult::TOOL)]
#[Description('The reporter only: everything made or changed in the journal in the window of your update report, newest first, a page at a time.')]
final class ReporterChangesReadTool extends JournalReadTool
{
    public function __construct(private readonly ReporterChangesReadResult $changes) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'page' => $schema->integer()->min(1),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->changes->read($arguments);
    }
}
