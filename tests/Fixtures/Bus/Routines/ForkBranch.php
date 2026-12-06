<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

enum ForkBranch: string
{
    case Generator = 'routine_generator_fork';
    case Pipeline = 'routine_pipeline_fork';
}
