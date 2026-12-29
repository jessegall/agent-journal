<?php

declare(strict_types=1);

namespace App\Engine\Settings\Contracts;

use App\Engine\Settings;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The one id this installation keeps for good, so what it made outside its database can be found by it.
 */
#[Scoped]
#[Bind(Settings\InstallationId::class)]
interface InstallationId
{
    /**
     * The id, a ULID.
     */
    public function value(): string;
}
