<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Enums\SegmentEndType;
use Spatie\LaravelData\Dto;

/**
 * How a segment's process ended. Only an exit has a status code and only a signal has a signal number, so a signalled
 * segment never reads as status 0.
 *
 * @deprecated
 */
final class SegmentEnd extends Dto
{
    private function __construct(
        public readonly SegmentEndType $type,
        public readonly int $code,
        public readonly string|null $reason = null,
    ) {}

    public static function notYet(): self
    {
        return new self(SegmentEndType::NotYet, 0);
    }

    public static function exited(int $status): self
    {
        return new self(SegmentEndType::Exited, $status);
    }

    public static function signalled(int $signal): self
    {
        return new self(SegmentEndType::Signalled, $signal);
    }

    public static function unavailable(string $reason): self
    {
        return new self(SegmentEndType::Unavailable, 0, $reason);
    }

    /**
     * The end a run event or a stored row describes by its type and the fields that type fills.
     */
    public static function described(SegmentEndType $type, int|null $code = null, string|null $reason = null): self
    {
        return match ($type) {
            SegmentEndType::NotYet => self::notYet(),
            SegmentEndType::Exited => self::exited((int) $code),
            SegmentEndType::Signalled => self::signalled((int) $code),
            SegmentEndType::Unavailable => self::unavailable((string) $reason),
        };
    }

    public function hasEnded(): bool
    {
        return $this->type !== SegmentEndType::NotYet;
    }

    /**
     * The exit status, which only an exited segment has.
     */
    public function hasStatus(): bool
    {
        return $this->type->hasStatus();
    }
}
