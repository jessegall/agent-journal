<?php

declare(strict_types=1);

namespace App\Support\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Data\ShellTree;
use App\Processes\Grammar\Pipelines\ReadSourcePipeline;
use App\Support\Lines\ShellLine;
use App\Support\Pipelines\Pipes\FinishTree;
use App\Support\Pipelines\Pipes\StartAnalysis;

/**
 * A whole shell line: a fresh draft, the line read as its first source, and the finished tree.
 *
 * @implements PipelineDefinition<ShellLine, ShellTree>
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
