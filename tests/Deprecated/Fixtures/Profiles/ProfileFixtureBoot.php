<?php

declare(strict_types=1);

namespace Tests\Fixtures\Profiles;

use App\Deprecated\Domains\Domain;
use Domain\Chat\ChatDomain;
use Domain\Profiles\ProfilesDomain;
use Tests\Deprecated\Support\DomainBoot;

final readonly class ProfileFixtureBoot
{
    /**
     * @param  class-string<Domain>  ...$domains
     * @return list<class-string<Domain>>
     */
    public static function alongside(string ...$domains): array
    {
        return DomainBoot::withRequirements(ProfilesDomain::class, ...$domains);
    }

    /** @return list<class-string<Domain>> */
    public static function withChat(): array
    {
        return self::alongside(ChatDomain::class);
    }
}
