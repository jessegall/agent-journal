<?php

declare(strict_types=1);

namespace Domain\Plugins\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfilesDomain;

/**
 * Has the profiles of the plugins there or gone as soon as a plugin goes on or off or changes its release.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class RefreshPluginProfiles
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * Has the shipped profiles written again.
     */
    public function handle(): void
    {
        $this->profiles->refreshShipped();
    }
}
