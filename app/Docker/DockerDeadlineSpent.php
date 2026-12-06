<?php

declare(strict_types=1);

namespace App\Docker;

use RuntimeException;

final class DockerDeadlineSpent extends RuntimeException
{
    public static function forDispatch(): self
    {
        return new self('The turn ran out of time for Docker requests.');
    }
}
