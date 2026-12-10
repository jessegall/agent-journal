<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipes\ValidateCommandStart;
use App\Deprecated\Processes\Grammar\Syntax\Queries\CommandReaderQuery;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;

/**
 * command: the time budget and the start checked, then the reader for its kind.
 *
 * @implements PipelineDefinition<UnparsedCommand, NodeRead>
 *
 * @deprecated
 */
final readonly class ReadCommandPipeline implements PipelineDefinition
{
    public string $input = UnparsedCommand::class;

    public string $output = NodeRead::class;

    public function pipes(): array
    {
        return [
            ValidateCommandStart::class,
            Step::resolvedBy(fn (UnparsedCommand $toParse) => CommandReaderQuery::readerAt($toParse->cursor())),
        ];
    }
}
