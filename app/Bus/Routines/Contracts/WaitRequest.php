<?php

declare(strict_types=1);

namespace App\Bus\Routines\Contracts;

use App\Bus\Routines\WaitContext;
use App\Bus\Routines\WaitDefinition;

interface WaitRequest
{
    public function plan(WaitContext $context): WaitDefinition;
}
