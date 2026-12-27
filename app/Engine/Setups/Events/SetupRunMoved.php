<?php

declare(strict_types=1);

namespace App\Engine\Setups\Events;

/**
 * Raised when a setup went to another step.
 */
final readonly class SetupRunMoved extends SetupRunUpdated {}
