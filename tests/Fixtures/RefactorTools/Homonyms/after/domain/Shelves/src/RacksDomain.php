<?php

declare(strict_types=1);

namespace Library\Shelves;

use App\Engine\Domains\Attributes\Registers;

#[Registers(models: [Models\RacksDomain::class])]
final class RacksDomain {}
