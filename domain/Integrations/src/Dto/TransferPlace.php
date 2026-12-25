<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use Closure;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * The place of one transfer of Git among those that run at once. It is lost by itself soon after nobody keeps it any
 * more, so a transfer that is cut off never holds it for long.
 */
final class TransferPlace
{
    /**
     * How long it is held without being kept, in seconds.
     */
    public const int SECONDS = 120;

    /**
     * How often it is kept while the transfer goes on, in seconds.
     */
    private const int KEPT_EVERY = 20;

    private Carbon $keptAt;

    /**
     * @param  list<Lock>  $locks
     */
    public function __construct(private readonly array $locks)
    {
        $this->keptAt = Carbon::now();
    }

    /**
     * Keeps the place, as the transfer still goes on.
     */
    public function keep(): void
    {
        if ($this->keptAt->diffInSeconds(Carbon::now()) < self::KEPT_EVERY) {
            return;
        }

        $this->keptAt = Carbon::now();

        foreach ($this->locks as $lock) {
            $lock->refresh(self::SECONDS);
        }
    }

    /**
     * What the transfer gives, which holds the place until all of it was sent. The place is given back at once for a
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
     * The response, which gives the place back once all of it was sent; at once for one that is whole already.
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
     * Gives the place to the next transfer.
     */
    private function release(): void
    {
        foreach ($this->locks as $lock) {
            $lock->release();
        }
    }
}
