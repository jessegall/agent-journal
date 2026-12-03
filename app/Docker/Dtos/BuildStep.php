<?php

declare(strict_types=1);

namespace App\Docker\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One line of Docker's response to a build: a step's output, or the error that failed the build.
 *
 * @method static array<int, static> collect(list<array<string, mixed>> $steps)
 */
final class BuildStep extends Dto
{
    public function __construct(public readonly string|null $error = null) {}
}
