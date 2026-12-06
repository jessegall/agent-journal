<?php

declare(strict_types=1);

namespace App\Bus\Routines;

interface WaitRequest
{
    public function plan(WaitContext $context): WaitDefinition;
}
