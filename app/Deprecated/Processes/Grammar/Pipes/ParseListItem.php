<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Processes\Grammar\ListItem;
use App\Deprecated\Processes\Grammar\ListItemReading;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipelines\ReadAndOrPipeline;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedNode;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * Reads the next item of a list through the and-or pipeline.
 *
 * @extends PipelineAdapter<ListItemReading, NodeRead>
 *
 * @deprecated
 */
final readonly class ParseListItem extends PipelineAdapter
{
    protected function definition(): string
    {
        return ReadAndOrPipeline::class;
    }

    protected function produces(): string
    {
        return NodeRead::class;
    }

    protected function into(object $input): UnparsedNode
    {
        return $input->toParse->andOr();
    }

    protected function back(object $parsedCommand, object $input): ListItem
    {
        return new ListItem($input->toParse, $parsedCommand->node);
    }
}
