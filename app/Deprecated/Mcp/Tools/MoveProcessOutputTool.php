<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Processes\Commands\MoveOutput\MoveOutputCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('processes_move_output')]
#[DispatchesCommand(MoveOutputCommand::class)]
#[Description('Continue a timed command as a numbered process after its foreground wait runs out.')]
final class MoveProcessOutputTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'run_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): MoveOutputCommand
    {
        return new MoveOutputCommand(
            runId: $arguments->ulid('run_id'),
        );
    }

    /** @param  Option<mixed>  $replied */
    protected function present(Option $replied): ToolResult
    {
        if ($replied->isEmpty()) {
            return ToolResult::succeeded(['moved' => false]);
        }

        return ToolResult::succeeded(['output_number' => $replied->get()]);
    }
}
