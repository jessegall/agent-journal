<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use PHPUnit\Framework\AssertionFailedError;

/**
 * A step of a river of events failed, or a rule broke after it.
 */
final class StepFailed extends AssertionFailedError {}
