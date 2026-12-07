<?php

declare(strict_types=1);

namespace App\Bus\Dtos;

use App\Bus\Exceptions\CommandAdmissionRefused;
use App\Processes\Data\RecoveryCall;
use App\States\Engine\Enums\RefusalCode;
use Spatie\LaravelData\Dto;

final class CommandDecision extends Dto
{
    private function __construct(private readonly CommandAdmissionRefused|null $refusal = null) {}

    public static function allow(): self
    {
        return new self();
    }

    public static function refuse(RefusalCode $code, string $reason, RecoveryCall|null $recovery = null): self
    {
        return new self(CommandAdmissionRefused::forDecision($code, $reason, $recovery));
    }

    public function assertAllowed(): void
    {
        if ($this->refusal !== null) {
            throw $this->refusal;
        }
    }
}
