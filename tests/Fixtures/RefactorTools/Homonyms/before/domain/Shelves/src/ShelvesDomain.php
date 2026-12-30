<?php

declare(strict_types=1);

namespace Library\Shelves;

use App\Engine\Domains\Attributes\Registers;
use Library\Shelves\Models\Shelf;

#[Registers(models: [Shelf::class])]
final class ShelvesDomain {}
