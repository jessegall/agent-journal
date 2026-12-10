<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Processes\Grammar\Pipes\FinishTree;
use App\Deprecated\Processes\Grammar\Pipes\StartAnalysis;
use App\Deprecated\Support\Lines\ShellLine;
use App\Deprecated\Processes\Grammar\Pipelines\ReadSourcePipeline;

/**
 * A whole shell line: a fresh draft, the line read as its first source, and the finished tree.
 *
 * @implements PipelineDefinition<ShellLine, ShellTree>
 *
 * @deprecated
 */
final readonly class BuildShellTreePipeline implements PipelineDefinition
{
    public string $input = ShellLine::class;

    public string $output = ShellTree::class;

    public function pipes(): array
    {
        return [
            StartAnalysis::class,
            ReadSourcePipeline::class,
            FinishTree::class,
        ];
    }
}
