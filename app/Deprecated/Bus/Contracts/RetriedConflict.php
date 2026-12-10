<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use Throwable;

/**
 * Marks a failure that lost a race to a concurrent transaction: the outermost command attempt rolls back and runs
 * again from a fresh snapshot, as it does on a serialization failure.
 *
 * @deprecated
 */
interface RetriedConflict extends Throwable {}
