<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\States\Contracts\OneStackEvent;

/**
 * A turn on words from outside is over, after which what rested during it is owed again.
 */
interface OutsideTurnEndedEvent extends OneStackEvent {}
