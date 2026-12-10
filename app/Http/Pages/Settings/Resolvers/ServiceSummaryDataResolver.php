<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Services\Data\ServiceSummaryData;
use App\Http\Requests\Settings\SettingsRequest;
use App\Http\ServiceReport;
use Illuminate\Container\Attributes\Scoped;

/**
 * The services' counts and the machine's usage while the services section is open.
 *
 * @extends PageDataResolver<ServiceSummaryData|null>
 */
#[Scoped]
final class ServiceSummaryDataResolver extends PageDataResolver
{
    public const string SECTION = 'services';

    public function __construct(private readonly SettingsRequest $settings, private readonly ServiceReport $reports) {}

    protected function resolveValue(): ServiceSummaryData|null
    {
        if ($this->settings->section() !== self::SECTION) {
            return null;
        }

        return $this->reports->summary();
    }
}
