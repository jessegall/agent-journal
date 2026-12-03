<?php

declare(strict_types=1);

namespace App\Docker\Data;

use Spatie\LaravelData\Data;

/**
 * One line of Docker's response to a build: a step's output, or the error that failed the build.
 *
 * @method static array<int, static> collect(list<array<string, mixed>> $steps)
 */
final class BuildStepData extends Data
{
    public function __construct(public readonly string|null $error = null) {}
}
