<?php

declare(strict_types=1);

namespace Library\Shelves;

use App\Engine\Bus\Attributes\Bind;
use Library\Shelves\Roles;

#[Bind(Roles\RolesApi::class)]
final readonly class RolesApi implements Roles\RolesApi {}
