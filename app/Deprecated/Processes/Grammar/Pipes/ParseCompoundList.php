<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Processes\Grammar\CompoundProgress;
use App\Deprecated\Processes\Grammar\ListRead;
use App\Deprecated\Processes\Grammar\Pipelines\ReadListPipeline;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedList;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * Reads the list inside a subshell or group through the list pipeline again.
 *
 * @extends PipelineAdapter<CompoundProgress, ListRead>
 *
 * @deprecated
 */
final readonly class ParseCompoundList extends PipelineAdapter
{
    protected function definition(): string
    {
        return ReadListPipeline::class;
    }

    protected function produces(): string
    {
        return ListRead::class;
    }

    protected function into(object $input): UnparsedList
    {
        return $input->toParse->list($input->node);
    }

    protected function back(object $parsedList, object $input): CompoundProgress
    {
        return $input;
    }
}
