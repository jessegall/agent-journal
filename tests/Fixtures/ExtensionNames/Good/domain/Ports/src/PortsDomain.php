<?php

declare(strict_types=1);

namespace Cargo\Ports;

use App\Engine\Domains\Attributes\Registers;

#[Registers(models: ['cargo_port' => Port::class])]
final class PortsDomain {}
