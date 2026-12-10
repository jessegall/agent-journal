<?php

declare(strict_types=1);

namespace App\Bus\Contracts\Events;

use App\States\Contracts\Events\Event;

/**
 * An event that asks its listeners to fill in an answer while it is dispatched, such as the folders a start needs or
 * the registered state types: it is received at once, even inside a command, and never held until a commit.
 *
 * @deprecated
 */
interface RepliedAtOnce extends Event {}
