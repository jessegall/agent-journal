<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Reflection\Reflector;
use Closure;
use Override;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Runs one delivery of an event or job; a display-only one that fails is logged by its class and the failure's class,
 * and the work it describes goes on.
 */
final readonly class DisplayDelivery implements Contracts\DisplayDelivery
{
    public function __construct(private LoggerInterface $log) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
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
