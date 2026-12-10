<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipelines\Support;

use App\Deprecated\Bus\Contracts\PipelineContext as PipelineContextContract;

/**
 * The context a pipe that takes one is handed: the value carried to it.
 *
 * @deprecated
 */
final readonly class PipelineContext implements PipelineContextContract
{
    public function __construct(private object $carried) {}

    public function carried(): object
    {
        return $this->carried;
    }
}
