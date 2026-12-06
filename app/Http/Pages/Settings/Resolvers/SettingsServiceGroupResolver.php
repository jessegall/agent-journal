<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The group of services the address opens in the services section, the engine's when it names none.
 *
 * @extends Resolver<ServiceGroup>
 */
#[Scoped]
final class SettingsServiceGroupResolver extends Resolver
{
    public function __construct(private readonly SettingsRequest $request) {}

    protected function resolveValue(): ServiceGroup
    {
        return $this->request->serviceGroup();
    }
}
