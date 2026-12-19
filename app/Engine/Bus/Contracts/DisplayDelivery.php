<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use Closure;

/**
 * Runs one delivery of an event or job; a display-only one that fails is logged by its class and the failure's class,
 * and the work it describes goes on.
 */
interface DisplayDelivery
{
    /**
     * Runs the delivery to the class; only a display-only class has its failure caught.
     *
     * @param  class-string  $class
     * @param  Closure(): void  $deliver
     * @return void
     */
    public function attempt(string $class, Closure $deliver): void;
}
