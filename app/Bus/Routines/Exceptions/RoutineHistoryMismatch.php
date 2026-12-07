<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use App\Bus\Routines\HistoryPosition;
use App\Bus\Routines\RequestDescription;
use LogicException;

final class RoutineHistoryMismatch extends LogicException
{
    private function __construct(
        public readonly HistoryPosition $position,
        public readonly RequestDescription $expected,
        public readonly RequestDescription|null $yielded = null,
    ) {
        parent::__construct("Routine history differs in stream {$position->stream} at position {$position->position}.");
    }

    public static function at(
        HistoryPosition $position,
        RequestDescription $expected,
        RequestDescription|null $yielded = null,
    ): self {
        return new self($position, $expected, $yielded);
    }

    /**
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return [
            'code' => 'history_mismatch',
            'stream' => $this->position->stream,
            'position' => $this->position->position,
            'expected' => $this->expected->fields(),
            'yielded' => $this->yielded?->fields(),
        ];
    }
}
