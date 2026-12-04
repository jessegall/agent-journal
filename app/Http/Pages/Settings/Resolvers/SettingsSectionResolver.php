<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Settings\SettingsRequest;

/**
 * @extends Resolver<string>
 */
final class SettingsSectionResolver extends Resolver
{
    public function __construct(private readonly SettingsRequest $request) {}

    public function resolve(): string
    {
        return $this->request->section();
    }
}
