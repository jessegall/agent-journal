<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Settings;
use App\Http\Pages\Contracts\PageResolver;

/**
 * Every setting the domains declare, with its value.
 *
 * @implements PageResolver<list<SettingData>>
 */
final readonly class SettingsDataResolver implements PageResolver
{
    public function __construct(private Settings $settings) {}

    /**
     * Every setting with its value or its default.
     */
    public function resolve(): array
    {
        return $this->settings->all();
    }
}
