<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Services\Data\ServiceSummaryData;
use App\Deprecated\Http\Requests\Settings\SettingsRequest;
use App\Deprecated\Http\ServiceReport;
use Illuminate\Container\Attributes\Scoped;

/**
 * The services' counts and the machine's usage while the services section is open.
 *
 * @extends PageDataResolver<ServiceSummaryData|null>
 */
#[Scoped]
final class ServiceSummaryDataResolver extends PageDataResolver
{
    public function __construct(private readonly SettingsRequest $settings, private readonly ServiceReport $reports) {}

    protected function resolveValue(): ServiceSummaryData|null
    {
        if (! $this->settings->isServicesOpen()) {
            return null;
        }

        return $this->reports->summary();
    }
}
