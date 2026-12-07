<?php

declare(strict_types=1);

namespace App\Bus\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Bus\Contracts\Refusals\RefusalRecovery;
use App\Processes\Data\RecoveryCall;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

final class CommandAdmissionRefused extends RuntimeException implements CodedRefusal, CommandRefusal, RefusalRecovery
{
    private function __construct(
        private readonly RefusalCode $refusal,
        string $reason,
        public readonly RecoveryCall|null $recovery = null,
    ) {
        parent::__construct($reason);
    }

    public static function forDecision(RefusalCode $code, string $reason, RecoveryCall|null $recovery = null): self
    {
        return new self($code, $reason, $recovery);
    }

    public function refusalCode(): RefusalCode
    {
        return $this->refusal;
    }

    public function recovery(): RecoveryCall|null
    {
        return $this->recovery;
    }
}
