<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Contracts\WaitRequest;
use DateTimeImmutable;

final readonly class Until implements WaitRequest
{
    public function __construct(public DateTimeImmutable $at) {}

    public function plan(WaitContext $context): WaitDefinition
    {
        $utc = $context->utc($this->at);

        return $context->describe('until', ['at' => $utc], $this->at, null);
    }
}
