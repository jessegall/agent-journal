<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Optional;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * A profile whose nickname may be left out.
 */
final class Profile extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string|Optional $nickname = new Optional(),
    ) {}
}
