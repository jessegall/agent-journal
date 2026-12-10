<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Actors\Contracts\ActorTypeRegistry;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\Concerns\ParsesAssignmentArguments;
use App\Deprecated\Support\AssignmentResult;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * Maps single-record assignment arguments and outcomes for MCP.
 *
 * @deprecated
 */
abstract class AssignmentWriteTool extends JournalWriteTool
{
    use ParsesAssignmentArguments;

    /**
     * Takes the registered actor types, which the arguments are read against.
     */
    public function __construct(protected readonly ActorTypeRegistry $actorTypes) {}

    /**
     * @return array<string, Type>
     */
    final protected function recordSchema(JsonSchema $schema): array
    {
        return [
            'record_type' => $schema->string()->max(100)->required(),
            'record_id' => $this->recordIdArgument($schema),
        ];
    }

    /**
     * The record the tool's record type and id name.
     */
    final protected function record(ToolArgumentSet $arguments): RecordIdentity
    {
        return RecordIdentity::read($arguments->text('record_type'), $arguments->ulid('record_id'));
    }

    /**
     * @param  Option<AssignmentResult>  $replied
     */
    final protected function present(Option $replied): ToolResult
    {
        $change = $replied->get();

        $outcome = $change->outcomes[0];

        return ToolResult::succeeded([
            'outcome' => $outcome->type->value,
            'changed' => count($change->changes),
            'assignment' => $outcome->current?->reference->toArray(),
        ]);
    }
}
