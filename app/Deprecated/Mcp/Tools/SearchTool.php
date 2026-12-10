<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\DeclaredSearch;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Search\Dtos\SearchRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use App\Deprecated\Mcp\Tools\JournalReadTool;

/**
 * The one read-only search tool over every source the domains declare: words with an optional scope and limit, a
 * continuation of an earlier search, or a discovery page of the sources the caller may search.
 *
 * @deprecated
 */
#[IsReadOnly]
#[Name(DeclaredSearch::TOOL)]
#[Description('Search records and passages.')]
final class SearchTool extends JournalReadTool
{
    public function __construct(private readonly DeclaredSearch $search) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string(),
            'within' => $schema->string()->max(200),
            'limit' => $this->wholeNumberArgument($schema, SearchRequest::LIMIT_MAXIMUM),
            'continuation' => $schema->string(),
            'discover' => $schema->boolean(),
            'prefix' => $schema->string()->max(64),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->search->search($arguments);
    }
}
