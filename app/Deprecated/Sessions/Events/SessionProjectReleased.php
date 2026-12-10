<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Events\SessionProjectUpdated;
/**
 * A session released the project after its container exited.
 *
 * @deprecated
 */
final readonly class SessionProjectReleased extends SessionProjectUpdated {}
