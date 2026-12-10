<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Processes\Grammar\Lines\ReadSource;
use App\Deprecated\Processes\Grammar\Lines\ShellSource;
use App\Deprecated\Processes\Grammar\Pipes\AddSequenceNode;
use App\Deprecated\Processes\Grammar\Pipes\GuardDepth;
use App\Deprecated\Processes\Grammar\Pipes\RequireEndOfSource;
use App\Deprecated\Processes\Grammar\Pipes\ScanToken;
use App\Deprecated\Processes\Grammar\Pipelines\ReadListPipeline;

/**
 * One source, the whole line or a substitution inside it: its depth checked, its tokens scanned and its list read
 * into a Sequence node through the shell grammar's nested pipelines.
 *
 * @implements PipelineDefinition<ShellSource, ReadSource>
 *
 * @deprecated
 */
final readonly class ReadSourcePipeline implements PipelineDefinition
{
    public string $input = ShellSource::class;

    public string $output = ReadSource::class;

    public function pipes(): array
    {
        return [
            GuardDepth::class,
            ScanToken::class,
            AddSequenceNode::class,
            ReadListPipeline::class,
            RequireEndOfSource::class,
        ];
    }
}
