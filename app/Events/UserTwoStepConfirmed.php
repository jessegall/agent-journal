<?php

declare(strict_types=1);

namespace App\Events;

/**
 * Raised when a user turned on two-step sign-in.
 */
final readonly class UserTwoStepConfirmed extends UserUpdated {}
