<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class HistoryPosition
{
    public const string MAIN = 'main';

    public function __construct(public string $workflowId, public string $stream, public int $position) {}

    public function next(): self
    {
        return new self($this->workflowId, $this->stream, $this->position + 1);
    }
}
