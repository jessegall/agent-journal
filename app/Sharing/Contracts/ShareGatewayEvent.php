<?php

declare(strict_types=1);

namespace App\Sharing\Contracts;

use App\Sharing\SharingEntity;
use App\States\Contracts\Events\Event;

/**
 * A change of a share gateway configuration: changed or made the default.
 */
interface ShareGatewayEvent extends Event, SharingEntity {}
