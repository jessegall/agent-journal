<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Processes\Grammar\AndOrChain;
use App\Deprecated\Processes\Grammar\AndOrLink;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipelines\ReadPipedCommandsPipeline;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedNode;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * Reads the pipeline after an && or || and joins it to the chain from the left.
 *
 * @extends PipelineAdapter<AndOrLink, NodeRead>
 *
 * @deprecated
 */
final readonly class ParseNextAndOrOperand extends PipelineAdapter
{
    protected function definition(): string
    {
        return ReadPipedCommandsPipeline::class;
    }

    protected function produces(): string
    {
        return NodeRead::class;
    }

    protected function into(object $input): UnparsedNode
    {
        return $input->chain->toParse;
    }

    protected function back(object $parsedPipeline, object $input): AndOrChain
    {
        return $input->joinedWith($parsedPipeline->node);
    }
}
