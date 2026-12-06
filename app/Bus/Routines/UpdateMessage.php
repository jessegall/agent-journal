<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class UpdateMessage
{
    public function __construct(public string $runId, public string $key) {}
}
