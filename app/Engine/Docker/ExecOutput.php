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
     * Reads up to the byte limit of the run's output.
     *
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

    /**
     * Whether the output is closed and all of it has been read.
     */
    public function hasEnded(): bool
    {
        return $this->isClosed() && $this->received->getSize() === 0;
    }

    /**
     * Whether Docker has closed the output.
     */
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

    /**
     * Whether nothing waits to be read while the output is still open.
     */
    private function needsBytes(): bool
    {
        return $this->received->getSize() === 0 && ! $this->isClosed();
    }

    /**
     * Whether the reply is a failure instead of a response.
     *
     * @phpstan-assert-if-true Throwable $reply
     */
    private static function isTransferFailure(mixed $reply): bool
    {
        return $reply instanceof Throwable;
    }
}
