<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Data\SessionProjectVersion;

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
