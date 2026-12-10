<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Bus\Contracts\ReceiptRefusal;
use App\Deprecated\Bus\Contracts\Refusals\RefusalRecovery;
use App\Deprecated\Processes\Data\RecoveryCall;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The refusal a write got the first time, given again to a retry with the same request key.
 *
 * @deprecated
 */
final class RefusalReplayed extends RuntimeException implements
    CodedRefusal,
    CommandRefusal,
    ReceiptRefusal,
    RefusalRecovery
{
    use RendersRefusal;

    private function __construct(
        private readonly RefusalCode $storedCode,
        string $message,
        private readonly RecoveryCall|null $storedRecovery = null,
    ) {
        parent::__construct($message);
    }

    public static function of(RefusalCode $code, string $message, RecoveryCall|null $recovery = null): self
    {
        return new self($code, $message, $recovery);
    }

    public function refusalCode(): RefusalCode
    {
        return $this->storedCode;
    }

    public function recovery(): RecoveryCall|null
    {
        return $this->storedRecovery;
    }

    /**
     * @return array<string, mixed>
     */
    protected function details(): array
    {
        return RecoveryCall::detailsOf($this->storedRecovery);
    }

    protected function status(): int
    {
        return Response::HTTP_CONFLICT;
    }
}
