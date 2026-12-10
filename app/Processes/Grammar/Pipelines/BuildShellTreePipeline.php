<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Processes\Dtos\ShellTree;
use App\Processes\Grammar\Pipes\FinishTree;
use App\Processes\Grammar\Pipes\StartAnalysis;
use App\Support\Lines\ShellLine;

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
