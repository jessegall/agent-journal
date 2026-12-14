<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event of a chat started in a linked folder on a user's machine.
 */
interface TerminalChatEvent extends BusMessage {}
