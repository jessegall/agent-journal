<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalReadTool;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Support\Mcp\RulesListResult;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * @deprecated
 */
#[IsReadOnly]
#[Name(RulesListResult::TOOL)]
#[Description('List rules by state, defaulting to the active rules.')]
final class RulesListTool extends JournalReadTool
{
    public function __construct(private readonly RulesListResult $rules) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'state' => $this->caseArgument($schema, RuleStatus::class),
            'page' => $schema->integer()->min(1),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->rules->read($arguments);
    }
}
