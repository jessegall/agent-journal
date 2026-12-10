<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Documents\Enums\AttentionFilter;
use Domain\Documents\Support\Mcp\PublicationListReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * @deprecated
 */
#[IsReadOnly]
#[Name('reports_list')]
#[Description('List reports by state, search and page.')]
final class ReportsListTool extends PublicationReadTool
{
    public function __construct(private readonly PublicationListReader $publications) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->max(200),
            'state' => $this->caseArgument($schema, AttentionFilter::class),
            'page' => $schema->integer()->min(1),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->publications->reports($arguments);
    }
}
