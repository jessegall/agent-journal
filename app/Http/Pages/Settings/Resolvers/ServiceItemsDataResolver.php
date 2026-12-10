<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Services\Data\ServicesPageData;
use App\Http\Requests\Settings\SettingsRequest;
use App\Http\ServiceReport;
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
        if ($this->settings->section() !== ServiceSummaryDataResolver::SECTION) {
            return null;
        }

        return $this->reports->of($this->settings->serviceGroup());
    }
}
