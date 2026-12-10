<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Exceptions\ExecStreamFailed;
use GuzzleHttp\Handler\CurlMultiHandler;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\BufferStream;
use Throwable;

/**
 * The raw output of an exec started with its output attached: each read moves the transfer on by one wait of at most a
 * second and returns what arrived, nothing while the command is silent; the output has ended once Docker closed the
 * connection and every byte was read.
 *
 * @deprecated
 */
final readonly class ExecOutput
{
    public function __construct(
        private CurlMultiHandler $transfer,
        private BufferStream $received,
        private PromiseInterface $exchange,
        private string $execId,
    ) {}

    /**
     * @throws ExecStreamFailed
     */
    public function read(int $byteLimit): string
    {
        if ($this->needsBytes()) {
            $this->transfer->tick();
        }

        if ($this->isClosed()) {
            $this->assertReplied();
        }

        return $this->received->read(max(1, $byteLimit));
    }

    public function hasEnded(): bool
    {
        return $this->isClosed() && $this->received->getSize() === 0;
    }

    private function isClosed(): bool
    {
        return $this->exchange->getState() !== PromiseInterface::PENDING;
    }

    /**
     * Docker answered the start with its output; a refusal or a lost connection throws.
     *
     * @throws ExecStreamFailed
     */
    private function assertReplied(): void
    {
        try {
            $reply = $this->exchange->wait();
        } catch (Throwable $failure) {
            throw ExecStreamFailed::lost($this->execId, $failure);
        }

        // A failed request resolves to its exception rather than rejecting.
        if (self::isTransferFailure($reply)) {
            throw ExecStreamFailed::lost($this->execId, $reply);
        }

        if (! $reply->successful()) {
            throw ExecStreamFailed::refused($this->execId, (string) $reply->status());
        }
    }

    private function needsBytes(): bool
    {
        return $this->received->getSize() === 0 && ! $this->isClosed();
    }

    /** @phpstan-assert-if-true Throwable $reply */
    private static function isTransferFailure(mixed $reply): bool
    {
        return $reply instanceof Throwable;
    }
}
