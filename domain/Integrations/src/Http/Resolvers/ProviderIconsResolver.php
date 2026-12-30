<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Models\ServiceIcon;
use Domain\Integrations\Support\ProviderSiteReader;
use Override;

/**
 * The address of the kept icon behind each brand icon that has one.
 *
 * @implements PageResolver<array<string, string>>
 */
final readonly class ProviderIconsResolver implements PageResolver
{
    public function __construct(private ProviderSiteReader $providers) {}

    /**
     * The address by the icon's value; an icon whose provider has none kept is left out.
     *
     * @return array<string, string>
     */
    #[Override]
    public function resolve(): array
    {
        $sites = $this->providers->read();
        $hosts = array_values($sites);
        $kept = ServiceIcon::query()->shownFor($hosts)->limit(count($hosts))->pluck('id', 'host');
        $addresses = [];

        foreach ($sites as $icon => $host) {
            foreach ($kept->only($host) as $id) {
                $addresses[$icon] = route('integrations.icons.show', $id, false);
            }
        }

        return $addresses;
    }
}
