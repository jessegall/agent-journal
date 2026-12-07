<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Contracts\WaitRequest;

final readonly class Timer implements WaitRequest
{
    public function __construct(public int $seconds) {}

    public function plan(WaitContext $context): WaitDefinition
    {
        $deadline = $context->deadline($this->seconds);

        return $context->describe('timer', ['seconds' => $this->seconds], $deadline, null);
    }
}
