<?php

declare(strict_types=1);

namespace App\Profiles\Policies;

use App\Access\Contracts\Policy;
use App\Profiles\Models\Profile;

final readonly class ProfileCheckPolicy implements Policy
{
    public static function model(): string
    {
        return Profile::class;
    }
}
