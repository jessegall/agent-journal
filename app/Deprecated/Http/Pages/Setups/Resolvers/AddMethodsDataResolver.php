<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Resolvers;

use App\Deprecated\Accounts\Data\DriverMethodsData;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The ways each driver signs in, which the add-account wizard offers when it opens.
 *
 * @extends PageDataResolver<list<DriverMethodsData>>
 */
#[Scoped]
final class AddMethodsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly DriverService $drivers,
    ) {}

    /**
     * @return list<DriverMethodsData>
     */
    protected function resolveValue(): array
    {
        return array_map(DriverMethodsData::fromAgentDriver(...), $this->drivers->containerDrivers());
    }
}
