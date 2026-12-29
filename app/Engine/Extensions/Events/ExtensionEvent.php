<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to an extension or to the look at one.
 */
interface ExtensionEvent extends BusMessage {}
