<?php

declare(strict_types=1);

namespace App\Bus\Routines\Contracts;

use App\Bus\Routines\Flow;

interface PipelineRoutine
{
    /**
     * @return list<class-string|Flow>
     */
    public static function pipes(): array;
}
