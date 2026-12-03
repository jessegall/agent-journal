<?php

declare(strict_types=1);

namespace App\Docker;

use App\Docker\Exceptions\ExecStreamFailed;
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
     * @throws ExecStreamFailed
     */
    public function read(int $byteLimit): string
    {
        if ($this->received->getSize() === 0 && ! $this->isClosed()) {
            $this->transfer->tick();
        }

        if ($this->isClosed()) {
            $this->assertAnswered();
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
    private function assertAnswered(): void
    {
        try {
            $answer = $this->exchange->wait();
        } catch (Throwable $failure) {
            throw ExecStreamFailed::lost($this->execId, $failure);
        }

        // A failed request resolves to its exception rather than rejecting.
        if ($answer instanceof Throwable) {
            throw ExecStreamFailed::lost($this->execId, $answer);
        }

        if (! $answer->successful()) {
            throw ExecStreamFailed::refused($this->execId, (string) $answer->status());
        }
    }
}
