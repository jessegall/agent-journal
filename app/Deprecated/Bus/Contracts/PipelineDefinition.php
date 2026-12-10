<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Deprecated\Bus\Contracts\Pipable;

/**
 * A pipeline written down: its steps in order, each a pipe, another pipeline or an inline Step. It declares what it
 * takes and hands out as PipelineDefinition<TInput, TOutput> and in its input and output properties, which the runner
 * checks.
 *
 * @template-covariant TInput of object
 * @template-covariant TOutput of object
 *
 * @deprecated
 */
interface PipelineDefinition extends Pipable
{
    /**
     * The type of the value the pipeline takes.
     *
     * @var class-string<TInput>
     */
    public string $input { get; }

    /**
     * The type of the value the pipeline hands out.
     *
     * @var class-string<TOutput>
     */
    public string $output { get; }

    /**
     * @return list<class-string<Pipable>|Step>
     */
    public function pipes(): array;
}
