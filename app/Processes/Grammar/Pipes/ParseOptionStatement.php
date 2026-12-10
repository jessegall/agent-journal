<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipes;

use App\Processes\Grammar\NodeRead;
use App\Processes\Grammar\Pipelines\ReadSimpleCommandPipeline;
use App\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Processes\Grammar\Unparsed\UnparsedOptionStatement;
use App\Processes\Support\PipelineAdapter;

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
