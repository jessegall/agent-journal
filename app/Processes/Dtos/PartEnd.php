<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Processes\Enums\PartEndType;
use Spatie\LaravelData\Dto;

/**
 * How a part's process ended. Only an exit has a status code and only a signal has a signal number, so a signalled
 * part never reads as status 0.
 */
final class PartEnd extends Dto
{
    private function __construct(
        public readonly PartEndType $type,
        public readonly int $code,
        public readonly string|null $reason,
    ) {}

    public static function notYet(): self
    {
        return new self(PartEndType::NotYet, 0, null);
    }

    public static function exited(int $status): self
    {
        return new self(PartEndType::Exited, $status, null);
    }

    public static function signalled(int $signal): self
    {
        return new self(PartEndType::Signalled, $signal, null);
    }

    public static function unavailable(string $reason): self
    {
        return new self(PartEndType::Unavailable, 0, $reason);
    }

    public function hasEnded(): bool
    {
        return $this->type !== PartEndType::NotYet;
    }

    /**
     * The exit status, which only an exited part has.
     */
    public function hasStatus(): bool
    {
        return $this->type->hasStatus();
    }
}
