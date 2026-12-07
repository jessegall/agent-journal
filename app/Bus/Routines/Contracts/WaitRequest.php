<?php

declare(strict_types=1);

namespace App\Bus\Routines\Contracts;

use App\Bus\Routines\WaitContext;
use App\Bus\Routines\WaitDefinition;

interface WaitRequest
{
    /**
     * What the routine waits for and until when, worked out from where the routine stands.
     */
    public function plan(WaitContext $context): WaitDefinition;
}
