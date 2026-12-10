<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class SettingsSectionDataResolver extends PageDataResolver
{
    public function __construct(private readonly SettingsRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->section();
    }
}
