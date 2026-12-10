<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Dtos;

use App\Deprecated\States\Engine\Enums\StepStatus;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class StepOutcome extends Dto
{
    private function __construct(
        public readonly StepStatus $status,
        public readonly string|null $port = null,
        public readonly string|null $evidence = null,
    ) {}

    public static function completed(string $port, string|null $evidence = null): self
    {
        return new self(StepStatus::Completed, $port, $evidence);
    }

    public static function failed(string $diagnostic): self
    {
        return new self(StepStatus::Failed, 'failure', $diagnostic);
    }

    public static function pending(string $reference): self
    {
        return new self(StepStatus::Pending, null, $reference);
    }

    /**
     * The outcome a host reported for a step it ran or read.
     */
    public static function reported(StepStatus $status, string|null $port = null, string|null $evidence = null): self
    {
        return new self($status, $port, $evidence);
    }

    public static function uncertain(string $evidence): self
    {
        return new self(StepStatus::Uncertain, null, $evidence);
    }
}
