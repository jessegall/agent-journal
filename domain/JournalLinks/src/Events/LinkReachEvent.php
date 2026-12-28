<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that changes what an agent may do in a chat with another journal: a link came or ended, or a user changed
 * whether the work there is allowed. A message in such a chat changes nothing about it.
 */
interface LinkReachEvent extends BusMessage {}
