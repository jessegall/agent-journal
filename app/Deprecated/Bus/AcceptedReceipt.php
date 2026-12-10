<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Exceptions\RequestKeyMissing;
use Closure;

/**
 * The receipt the outermost command of this request was accepted under, for a write that keeps it as its origin.
 *
 * @deprecated
 */
final class AcceptedReceipt
{
    private string|null $receiptId = null;

    public function accept(string $receiptId): void
    {
        $this->receiptId = $receiptId;
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(Closure $work): mixed
    {
        $before = $this->receiptId;
        $this->receiptId = null;

        try {
            return $work();
        } finally {
            $this->receiptId = $before;
        }
    }

    /**
     * @param  class-string  $command
     *
     * @throws RequestKeyMissing
     */
    public function requireFor(string $command): string
    {
        return $this->receiptId ?? throw RequestKeyMissing::for($command);
    }
}
