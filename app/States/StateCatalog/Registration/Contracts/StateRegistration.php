<?php

declare(strict_types=1);

namespace App\States\StateCatalog\Registration\Contracts;

use App\States\Exceptions\StateTypeRepeated;
use App\States\Exceptions\StateTypesFrozen;
use App\States\StateLoading\RegisteredStateType;

/**
 * Where a domain registers its own state types, while the state types are built once per worker.
 *
 * @deprecated
 */
interface StateRegistration
{
    /**
     * Adds the state type under its own key.
     *
     * @throws StateTypeRepeated when the key is registered already
     * @throws StateTypesFrozen when the state types were built already
     */
    public function register(RegisteredStateType $type): void;
}
