<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Events\SessionProjectSnapshot;
/**
 * A session took its project into its container.
 *
 * @deprecated
 */
final readonly class SessionProjectAdmitted extends SessionProjectSnapshot {}
