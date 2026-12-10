<?php

declare(strict_types=1);

namespace App\Sessions\Events;

/**
 * A session released the project after its container exited.
 *
 * @deprecated
 */
final readonly class SessionProjectReleased extends SessionProjectUpdated {}
