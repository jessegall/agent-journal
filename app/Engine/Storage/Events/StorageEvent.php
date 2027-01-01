<?php

declare(strict_types=1);

namespace App\Engine\Storage\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that changed in what the journal takes on the disk.
 */
interface StorageEvent extends BusMessage {}
