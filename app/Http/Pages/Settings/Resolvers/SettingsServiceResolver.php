<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Settings\SettingsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The service whose log the address opens in the services section, or '' for none.
 *
 * @extends Resolver<string>
 */
#[Scoped]
final class SettingsServiceResolver extends Resolver
{
    public function __construct(private readonly SettingsRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->service();
    }
}
