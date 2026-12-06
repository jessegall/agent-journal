<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class ActionResult
{
    private function __construct(public mixed $answer, public ?Action $inverse) {}

    public static function returned(mixed $answer): self
    {
        return new self($answer, null);
    }

    public static function withUndo(mixed $answer, object $inverse): self
    {
        return new self($answer, new Action($inverse));
    }
}
