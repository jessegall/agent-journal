<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Runs one delivery of an event or job; a display-only one that fails is logged by its class and the failure's class,
 * and the work it describes goes on.
 */
#[Scoped]
final readonly class DisplayDelivery implements Contracts\DisplayDelivery
{
    public function __construct(private LoggerInterface $log, private ReflectorFactory $reflectors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function attempt(string $class, Closure $deliver): void
    {
        if (! $this->reflectors->make($class)->hasAttribute(DisplayOnly::class)) {
            $deliver();

            return;
        }

        try {
            $deliver();
        } catch (Throwable $failure) {
            $this->log->warning('Display delivery failed', [
                'class' => $class,
                'failure' => $failure::class,
                'place' => $failure->getFile().':'.$failure->getLine(),
                RecordSystemLogEntryData::COULD_NOT_WORK => true,
            ]);
        }
    }
}
