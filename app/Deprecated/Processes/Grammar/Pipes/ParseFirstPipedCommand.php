<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipelines\ReadCommandPipeline;
use App\Deprecated\Processes\Grammar\Unparsed\PipedCommandList;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedPipedCommandList;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * Reads the first command of a shell pipeline through the command pipeline.
 *
 * @extends PipelineAdapter<UnparsedPipedCommandList, NodeRead>
 *
 * @deprecated
 */
final readonly class ParseFirstPipedCommand extends PipelineAdapter
{
    protected function definition(): string
    {
        return ReadCommandPipeline::class;
    }

    protected function produces(): string
    {
        return NodeRead::class;
    }

    protected function into(object $input): UnparsedCommand
    {
        return $input->toParse->command();
    }

    protected function back(object $parsedCommand, object $input): PipedCommandList
    {
        return $input->withFirst($parsedCommand->node);
    }
}
