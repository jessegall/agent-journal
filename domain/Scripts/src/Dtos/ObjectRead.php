<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use App\Deprecated\States\Engine\Dtos\StepOutcome;
use Spatie\LaravelData\Dto;

/**
 * What reading one member of a script object gave: its value, or, when it could not be read, the step outcome that
 * says why: pending on a read the host has not answered yet, or failed with a diagnostic. A failed read is never a
 * value such as false.
 *
 * @deprecated
 */
final class ObjectRead extends Dto
{
    private function __construct(
        public readonly mixed $value,
        public readonly StepOutcome|null $unread = null,
    ) {}

    public static function value(mixed $value): self
    {
        return new self($value);
    }

    public static function pending(string $reference): self
    {
        return new self(null, StepOutcome::pending($reference));
    }

    public static function uncertain(string $diagnostic): self
    {
        return new self(null, StepOutcome::uncertain($diagnostic));
    }

    public static function failed(string $diagnostic): self
    {
        return new self(null, StepOutcome::failed($diagnostic));
    }
}
