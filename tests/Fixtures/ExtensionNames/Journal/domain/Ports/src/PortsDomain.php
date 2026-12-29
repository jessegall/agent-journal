<?php

declare(strict_types=1);

namespace Domain\Ports;

use App\Engine\Domains\Attributes\Registers;

#[Registers(models: ['port' => Port::class])]
final class PortsDomain {}
