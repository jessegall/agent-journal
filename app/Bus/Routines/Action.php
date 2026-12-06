<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class Action
{
    public function __construct(public object $input) {}
}
