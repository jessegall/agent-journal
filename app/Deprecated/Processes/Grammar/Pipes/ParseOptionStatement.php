<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipelines\ReadSimpleCommandPipeline;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedOptionStatement;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * Reads a shell option statement as a simple command, then marks it not supported.
 *
 * @extends PipelineAdapter<UnparsedOptionStatement, NodeRead>
 *
 * @deprecated
 */
final readonly class ParseOptionStatement extends PipelineAdapter
{
    protected function definition(): string
    {
        return ReadSimpleCommandPipeline::class;
    }

    protected function produces(): string
    {
        return NodeRead::class;
    }

    protected function into(object $input): UnparsedCommand
    {
        return $input->toParse;
    }

    protected function back(object $parsedStatement, object $input): NodeRead
    {
        $input->toParse->draft()->markStatementUnsupported($parsedStatement->node, $input->reason);

        return $parsedStatement;
    }
}
