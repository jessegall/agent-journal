<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Services\Data\ServicesPageData;
use App\Deprecated\Http\Requests\Settings\SettingsRequest;
use App\Deprecated\Http\ServiceReport;
use Illuminate\Container\Attributes\Scoped;

/**
 * The services of the one group the address opens, while the services section is open.
 *
 * @extends PageDataResolver<ServicesPageData|null>
 */
#[Scoped]
final class ServiceItemsDataResolver extends PageDataResolver
{
    public function __construct(private readonly SettingsRequest $settings, private readonly ServiceReport $reports) {}

    protected function resolveValue(): ServicesPageData|null
    {
        if (! $this->settings->isServicesOpen()) {
            return null;
        }

        return $this->reports->of($this->settings->serviceGroup());
    }
}
