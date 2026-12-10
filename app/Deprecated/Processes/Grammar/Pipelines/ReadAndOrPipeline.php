<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Deprecated\Processes\Grammar\AndOrChain;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipes\CompleteAndOrChain;
use App\Deprecated\Processes\Grammar\Pipes\ParseFirstAndOrOperand;
use App\Deprecated\Processes\Grammar\Pipes\ParseNextAndOrOperand;
use App\Deprecated\Processes\Grammar\Pipes\SkipAndOrOperator;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedNode;

/**
 * and_or := pipeline ((&& | ||) pipeline)*, joined from the left.
 *
 * @implements PipelineDefinition<UnparsedNode, NodeRead>
 *
 * @deprecated
 */
final readonly class ReadAndOrPipeline implements PipelineDefinition
{
    public string $input = UnparsedNode::class;

    public string $output = NodeRead::class;

    public function pipes(): array
    {
        return [
            ParseFirstAndOrOperand::class,
            Step::repeated(
                [SkipAndOrOperator::class, ParseNextAndOrOperand::class],
                while: fn (AndOrChain $chain) => $chain->isAtAndOr()
            ),
            CompleteAndOrChain::class,
        ];
    }
}
