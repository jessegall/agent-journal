<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A change of a share gateway configuration: changed or made the default.
 *
 * @deprecated
 */
interface ShareGatewayEvent extends Event {}
