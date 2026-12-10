<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Optional;

/**
 * Fills the optional nickname with an empty text instead of leaving it out.
 */
final class EmptyNickname
{
    public function profile(string $name): Profile
    {
        return Profile::from([
            'name' => $name,
            'nickname' => '',
        ]);
    }
}
