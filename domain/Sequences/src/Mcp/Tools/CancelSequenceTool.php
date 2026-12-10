<?php

declare(strict_types=1);

namespace Domain\Sequences\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalWriteTool;
use Domain\Sequences\Commands\CancelSequence\CancelSequenceCommand;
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
#[IsDestructive]
#[Name('sequences_cancel')]
#[DispatchesCommand(CancelSequenceCommand::class)]
#[Description('Cancel your sequence run and leave its remaining steps undone.')]
final class CancelSequenceTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'sequence_run_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): CancelSequenceCommand
    {
        return new CancelSequenceCommand(
            sequenceRunId: $arguments->ulid('sequence_run_id'),
        );
    }

    /** @param  Option<mixed>  $replied */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['cancelled' => true]);
    }
}
