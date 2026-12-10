<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Deprecated\Processes\Grammar\Lines\ReadSource;
use App\Deprecated\Processes\Grammar\Lines\ShellSource;
use App\Deprecated\Processes\Grammar\Pipelines\ReadSourcePipeline;
use App\Deprecated\Processes\Grammar\SubstitutionQueue;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * Reads a found substitution as a line of its own, through the line pipeline one level deeper.
 *
 * @extends PipelineAdapter<SubstitutionQueue, ReadSource>
 *
 * @deprecated
 */
final readonly class ParseFoundSubstitution extends PipelineAdapter
{
    protected function definition(): string
    {
        return ReadSourcePipeline::class;
    }

    protected function produces(): string
    {
        return ReadSource::class;
    }

    protected function into(object $input): ShellSource
    {
        return $input->foundSource();
    }

    protected function back(object $parsedSubstitution, object $input): SubstitutionQueue
    {
        return $input;
    }
}
