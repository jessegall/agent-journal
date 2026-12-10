<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Syntax\CommandReaders;

use App\Bus\Contracts\CommandReader;
use App\Processes\Grammar\NodeRead;
use App\Processes\Grammar\Pipelines\ReadCompoundPipeline;
use App\Processes\Grammar\Unparsed\UnparsedCommand;
use App\Processes\Grammar\Unparsed\UnparsedCompound;
use App\Processes\Support\PipelineAdapter;
use App\Support\Syntax\TokenCursor;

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
