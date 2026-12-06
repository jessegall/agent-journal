<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<string>
 */
#[Scoped]
final class SettingsSectionResolver extends Resolver
{
    public function __construct(private readonly SettingsRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->section();
    }
}
