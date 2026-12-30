<?php

declare(strict_types=1);

namespace Archive\Shelves;

use App\Engine\Bus\Attributes\Bind;
use Archive\Shelves\Roles;

#[Bind(Roles\RolesApi::class)]
final readonly class RolesApi implements Roles\RolesApi {}
