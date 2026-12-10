<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Contracts;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact that changes what users see on their pages; Web's one listener receives every fact that implements it.
 *
 * @deprecated
 */
interface ClientUpdate extends Event {}
