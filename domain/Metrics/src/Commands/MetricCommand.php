<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a metric.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class MetricCommand extends Command {}
