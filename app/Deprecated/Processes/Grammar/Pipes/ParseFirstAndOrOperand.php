<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Processes\Grammar\AndOrChain;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipelines\ReadPipedCommandsPipeline;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedNode;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * Reads the first pipeline of an and-or chain.
 *
 * @extends PipelineAdapter<UnparsedNode, NodeRead>
 *
 * @deprecated
 */
final readonly class ParseFirstAndOrOperand extends PipelineAdapter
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
        return $input;
    }

    protected function back(object $parsedPipeline, object $input): AndOrChain
    {
        return new AndOrChain($input, $parsedPipeline->node);
    }
}
