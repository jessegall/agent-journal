<?php

declare(strict_types=1);

namespace Tests\Fixtures\MessageLineJobs;

/**
 * Puts a job on the line that reads files.
 */
trait ReadsShelves
{
    public string $connection = 'files';
}
