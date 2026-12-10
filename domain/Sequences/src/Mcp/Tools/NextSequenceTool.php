<?php

declare(strict_types=1);

namespace Domain\Sequences\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalWriteTool;
use Domain\Sequences\Commands\AdvanceSequence\AdvanceSequenceCommand;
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
#[Name('sequences_next')]
#[DispatchesCommand(AdvanceSequenceCommand::class)]
#[Description('Finish the current step of your sequence and move to its next step.')]
final class NextSequenceTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'sequence_run_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): AdvanceSequenceCommand
    {
        return new AdvanceSequenceCommand(
            sequenceRunId: $arguments->ulid('sequence_run_id'),
        );
    }

    /** @param  Option<mixed>  $replied */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['advanced' => true]);
    }
}
