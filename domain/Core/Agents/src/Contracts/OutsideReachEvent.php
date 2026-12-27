<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that can change whether child agents may read outside their folder, also in a record of another domain.
 */
interface OutsideReachEvent extends BusMessage {}
