<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Reflection\Reflector;
use Closure;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Runs one delivery of an event or job; a display-only one that fails is logged by its class and the failure's class,
 * and the work it describes goes on.
 */
final readonly class DisplayDelivery
{
    public function __construct(private LoggerInterface $log) {}

    /**
     * Runs the delivery to the class; only a display-only class has its failure caught.
     *
     * @param  class-string  $class
     * @param  Closure(): void  $deliver
     * @return void
     */
    public function attempt(string $class, Closure $deliver): void
    {
        if (! Reflector::matchesType($class, DisplayOnly::class)) {
            $deliver();

            return;
        }

        try {
            $deliver();
        } catch (Throwable $failure) {
            $this->log->warning('Display delivery failed', [
                'class' => $class,
                'failure' => $failure::class,
            ]);
        }
    }
}
