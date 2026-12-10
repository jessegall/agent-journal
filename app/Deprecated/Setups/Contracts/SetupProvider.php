<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Contracts;

use App\Deprecated\Setups\Dtos\Support\Setup;

/**
 * A setup a domain offers the owner beside the welcome setup, declared with its steps.
 *
 * @deprecated
 */
interface SetupProvider
{
    /**
     * The setup with its steps, as the catalogue offers it to the owner.
     */
    public function declare(): Setup;
}
