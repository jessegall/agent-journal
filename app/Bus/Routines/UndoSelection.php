<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class UndoSelection
{
    public function __construct(public string $runId, public int $beforeSequence) {}
}
