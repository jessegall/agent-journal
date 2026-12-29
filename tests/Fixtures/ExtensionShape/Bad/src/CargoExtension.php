<?php

declare(strict_types=1);

namespace Cargo;

use App\Engine\Domains\Contracts\Extension;
use Cargo\Ports\PortsDomain;

final class CargoExtension implements Extension
{
    public function title(): string
    {
        return 'Cargo';
    }

    public function domains(): array
    {
        return [PortsDomain::class];
    }

    public function routes(): array
    {
        return [];
    }
}
