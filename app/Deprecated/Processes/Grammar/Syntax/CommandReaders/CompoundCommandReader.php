<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Syntax\CommandReaders;

use App\Deprecated\Bus\Contracts\CommandReader;
use App\Deprecated\Processes\Grammar\NodeRead;
use App\Deprecated\Processes\Grammar\Pipelines\ReadCompoundPipeline;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedCompound;
use App\Deprecated\Processes\Support\PipelineAdapter;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * ( list ) or { list }: read through the compound pipeline.
 *
 * @extends PipelineAdapter<UnparsedCommand, NodeRead>
 *
 * @deprecated
 */
final readonly class CompoundCommandReader extends PipelineAdapter implements CommandReader
{
    public static function reads(TokenCursor $cursor): bool
    {
        return UnparsedCompound::opensAt($cursor);
    }

    protected function definition(): string
    {
        return ReadCompoundPipeline::class;
    }

    protected function produces(): string
    {
        return NodeRead::class;
    }

    protected function into(object $input): UnparsedCompound
    {
        return $input->compound();
    }

    protected function back(object $parsedCommand, object $input): NodeRead
    {
        return $parsedCommand;
    }
}
