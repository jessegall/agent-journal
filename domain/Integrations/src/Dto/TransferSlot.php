<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use Closure;
use Illuminate\Cache\Lock;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * The slot of one transfer of Git among those that run at once. A read of the journal itself has one that holds nothing.
 */
final readonly class TransferSlot
{
    /**
     * How long it is held at most, in seconds: longer than the front door lets a transfer take, so a transfer that still
     * holds a request of the journal never lost its slot.
     */
    public const int SECONDS = 2100;

    /**
     * @param  list<Lock>  $locks
     */
    public function __construct(private array $locks) {}

    /**
     * What the transfer gives, which holds the slot until all of it was sent. The slot is given back at once for a
     * response that is whole already, and when there is none.
     *
     * @param  Closure(): Response  $transfer
     * @return Response
     */
    public function during(Closure $transfer): Response
    {
        try {
            return $this->heldBy($transfer());
        } catch (Throwable $broken) {
            $this->release();

            throw $broken;
        }
    }

    /**
     * The response, which gives the slot back once all of it was sent; at once for one that is whole already.
     */
    private function heldBy(Response $response): Response
    {
        if (! $response instanceof StreamedResponse) {
            $this->release();

            return $response;
        }

        $send = $response->getCallback() ?? static fn (): null => null;

        return $response->setCallback(function () use ($send): void {
            try {
                $send();
            } finally {
                $this->release();
            }
        });
    }

    /**
     * Gives the slot to the next transfer.
     */
    private function release(): void
    {
        foreach ($this->locks as $lock) {
            $lock->release();
        }
    }
}
