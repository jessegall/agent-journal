<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Services\Enums\ServiceGroup;
use App\Deprecated\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The group of services the address opens in the services section, the engine's when it names none.
 *
 * @extends PageDataResolver<ServiceGroup>
 */
#[Scoped]
final class SettingsServiceGroupDataResolver extends PageDataResolver
{
    public function __construct(private readonly SettingsRequest $request) {}

    protected function resolveValue(): ServiceGroup
    {
        return $this->request->serviceGroup();
    }
}
