<?php

declare(strict_types=1);

namespace App\Http\Dialogs\Contracts;

use App\Engine\Sharing\Contracts\PublicAddressSource;
use App\Http\Data\ShareAddressData;

/**
 * The public address as the share dialog shows it, and what can be done while there is none.
 */
interface ShareAddressSource extends PublicAddressSource
{
    /**
     * The address as it is now for whoever looks, with the services that could give one.
     */
    public function read(): ShareAddressData;
}
