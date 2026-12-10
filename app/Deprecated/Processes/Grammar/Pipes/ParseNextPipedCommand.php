<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipelines\ReadCommandPipeline;
use App\Deprecated\Processes\Grammar\Unparsed\PipedCommandList;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * Reads the command after a | or |& through the command pipeline.
 *
 * @extends PipelineAdapter<PipedCommandList, NodeRead>
 *
 * @deprecated
 */
final readonly class ParseNextPipedCommand extends PipelineAdapter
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
        return $input->command();
    }

    protected function back(object $parsedCommand, object $input): PipedCommandList
    {
        return $input->with($parsedCommand->node);
    }
}
