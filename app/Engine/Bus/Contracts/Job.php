<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A message the bus runs as a job: on the queue when it should queue, at once after the commit otherwise, in the order
 * it was yielded.
 */
interface Job extends BusMessage {}
