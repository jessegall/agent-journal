<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Exceptions;

use App\Deprecated\Bus\Dtos\ListenerRun;
use RuntimeException;
use Throwable;

/**
 * A listener of a committed fact failed. The producer stays committed and the other facts still go out; the failure is
 * reported, retried when its listener is marked, and never thrown to the command's caller.
 *
 * @deprecated
 */
final class CommittedFactListenerFailed extends RuntimeException
{
    private function __construct(
        string $message,
        public readonly string $event,
        public readonly string $listener,
        public readonly Throwable $cause,
        public readonly ListenerRun|null $run = null,
    ) {
        parent::__construct($message, previous: $cause);
    }

    public static function for(string $event, Throwable $failure): self
    {
        return self::of($event, 'a listener', $failure);
    }

    public static function of(string $event, string $listener, Throwable $failure, ListenerRun|null $run = null): self
    {
        $cause = $failure::class;

        return new self(
            "{$listener} failed on the committed fact {$event} with {$cause}: {$failure->getMessage()}",
            $event,
            $listener,
            $failure,
            $run,
        );
    }

    /**
     * What the report of the failure carries beside its class and message: the fact and the listener that failed.
     *
     * @return array{event: string, listener: string}
     */
    public function context(): array
    {
        return [
            'event' => $this->event,
            'listener' => $this->listener,
        ];
    }
}
