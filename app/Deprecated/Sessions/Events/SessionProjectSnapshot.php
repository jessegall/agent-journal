<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Data\SessionProjectVersion;
use App\Deprecated\Sessions\Events\SessionProjectUpdated;

/**
 * @deprecated
 */
abstract readonly class SessionProjectSnapshot extends SessionProjectUpdated
{
    public function __construct(SessionProjectVersion $version, public string $folder)
    {
        parent::__construct($version);
    }
}
