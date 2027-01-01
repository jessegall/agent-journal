<?php

declare(strict_types=1);

namespace App\Engine\States\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

/**
 * The walk of an event yielded commands that run at once, which only a command of its own can do. It is no fault, so it
 * is not reported.
 */
final class WalkNeedsOwnCommand extends RuntimeException implements ShouldntReport {}
