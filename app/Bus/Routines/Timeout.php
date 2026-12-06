<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class Timeout
{
    public function __construct(public int $seconds, public Action|Await $request) {}
}
