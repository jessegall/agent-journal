<?php

declare(strict_types=1);

namespace App\Support\Docker\Data;

use Spatie\LaravelData\Data;

/**
 * One line of Docker's answer to a build: a step's output, or the error that failed the build.
 */
final class BuildStepData extends Data
{
    public function __construct(public readonly string|null $error = null) {}
}
