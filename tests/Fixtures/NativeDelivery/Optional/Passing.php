<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Optional;

/**
 * Leaves the optional nickname out.
 */
final class Passing
{
    public function profile(string $name): Profile
    {
        return Profile::from(['name' => $name]);
    }
}
