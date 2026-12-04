<?php

declare(strict_types=1);

namespace App\Sessions\Events;

/**
 * A session released the project after its container exited.
 */
final readonly class SessionProjectReleased extends SessionProjectUpdated {}
