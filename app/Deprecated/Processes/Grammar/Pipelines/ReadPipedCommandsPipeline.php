<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipes\AddPipedCommandsNode;
use App\Deprecated\Processes\Grammar\Pipes\NoteNegation;
use App\Deprecated\Processes\Grammar\Pipes\ParseFirstPipedCommand;
use App\Deprecated\Processes\Grammar\Pipes\ParseNextPipedCommand;
use App\Deprecated\Processes\Grammar\Pipes\SkipPipeSymbol;
use App\Deprecated\Processes\Grammar\Unparsed\PipedCommandList;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedNode;

/**
 * pipeline := [!] command ((| | |&) command)*.
 *
 * @implements PipelineDefinition<UnparsedNode, NodeRead>
 *
 * @deprecated
 */
final readonly class ReadPipedCommandsPipeline implements PipelineDefinition
{
    public string $input = UnparsedNode::class;

    public string $output = NodeRead::class;

    public function pipes(): array
    {
        return [
            NoteNegation::class,
            ParseFirstPipedCommand::class,
            Step::repeated(
                [SkipPipeSymbol::class, ParseNextPipedCommand::class],
                while: fn (PipedCommandList $commands) => $commands->isAtPipeSymbol()
            ),
            AddPipedCommandsNode::class,
        ];
    }
}
