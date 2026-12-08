<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Services\Data\ServicesPageData;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Http\Requests\Settings\SettingsRequest;
use App\Http\ServiceReport;
use Illuminate\Container\Attributes\Scoped;

/**
 * Every group of the installation's services, as the Services section shows them, while that section is open.
 *
 * @extends PageDataResolver<list<ServicesPageData>|null>
 */
#[Scoped]
final class ServiceReportsDataResolver extends PageDataResolver
{
    public const string SECTION = 'services';

    public function __construct(private readonly SettingsRequest $settings, private readonly ServiceReport $reports) {}

    /**
     * @return list<ServicesPageData>|null
     */
    protected function resolveValue(): array|null
    {
        if ($this->settings->section() !== self::SECTION) {
            return null;
        }

        return array_map($this->reports->of(...), ServiceGroup::cases());
    }
}
