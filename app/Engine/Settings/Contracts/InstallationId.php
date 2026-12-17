<?php

declare(strict_types=1);

namespace App\Engine\Settings\Contracts;

/**
 * The one id this installation keeps for good, so what it made outside its database can be found by it.
 */
interface InstallationId
{
    /**
     * The id, a ULID.
     */
    public function value(): string;
}
