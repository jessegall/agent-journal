<?php

declare(strict_types=1);

namespace App\Profiles\Resolvers;

use App\Http\View\Profiles\ProfileRow;
use App\Models\Profiles\Profile;
use App\Resolvers\Resolver;

/**
 * The first hundred profiles as the Profiles page lists them.
 *
 * @extends Resolver<list<ProfileRow>>
 */
final class ProfileRowsResolver extends Resolver
{
    private const int ROWS = 100;

    /**
     * @return list<ProfileRow>
     */
    public function resolve(): array
    {
        return array_map(ProfileRow::fromProfile(...), Profile::findListed(self::ROWS));
    }
}
