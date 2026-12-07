<?php

declare(strict_types=1);

namespace App\Bus\Routines;

final readonly class ActionResult
{
    private function __construct(
        public mixed $result,
        public Action|null $inverse = null,
        public ActionIdentity|null $discharge = null,
    ) {}

    public static function returned(mixed $result): self
    {
        return new self($result);
    }

    public static function withUndo(mixed $result, object $inverse): self
    {
        return new self($result, new Action($inverse));
    }

    public static function discharging(mixed $result, ActionIdentity $identity): self
    {
        return new self($result, null, $identity);
    }
}
