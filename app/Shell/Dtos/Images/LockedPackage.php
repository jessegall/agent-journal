<?php

declare(strict_types=1);

namespace App\Shell\Dtos\Images;

use Spatie\LaravelData\Dto;

/**
 * One package a lock file pins: its name, when the lock names it, and the version installed.
 */
final class LockedPackage extends Dto
{
    public function __construct(
        public readonly string $version = '',
        public readonly string $name = '',
    ) {}
}
