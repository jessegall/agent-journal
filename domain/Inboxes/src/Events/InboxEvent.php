<?php

declare(strict_types=1);

namespace Domain\Inboxes\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to an inbox or its members.
 */
interface InboxEvent extends BusMessage {}
