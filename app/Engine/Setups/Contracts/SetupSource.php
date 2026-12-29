<?php

declare(strict_types=1);

namespace App\Engine\Setups\Contracts;

use App\Engine\Setups\Dto\Setup;

/**
 * An extension with a setup of its own, which a domain names in its extensions.
 */
interface SetupSource
{
    /**
     * The setup: its key, its title and its stages in order.
     */
    public function setup(): Setup;
}
