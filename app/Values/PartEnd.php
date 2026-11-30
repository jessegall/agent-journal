<?php

declare(strict_types=1);

namespace App\Values;

use App\Processes\Enums\PartEndType;

/**
 * How a part's process ended. Only an exit has a status code and only a signal has a signal number, so a signalled
 * part never reads as status 0.
 */
final readonly class PartEnd
{
    /**
     * The status journal-runner exec-part exits with when the container's executor ended before it answered how the
     * part ended (programs/runner/cmd/journal-runner/exec_part.go).
     */
    public const int EXECUTOR_LOST = 125;

    private function __construct(public PartEndType $type, public int $code, public string $reason) {}

    public static function notYet(): self
    {
        return new self(PartEndType::NotYet, 0, '');
    }

    public static function exited(int $status): self
    {
        return new self(PartEndType::Exited, $status, '');
    }

    public static function signalled(int $signal): self
    {
        return new self(PartEndType::Signalled, $signal, '');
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
        return $this->type === PartEndType::Exited;
    }

    /**
     * Whether the part exited with the status the executor relay gives a part whose executor ended before it answered.
     */
    public function isExecutorLoss(): bool
    {
        return $this->type === PartEndType::Exited && $this->code === self::EXECUTOR_LOST;
    }
}
