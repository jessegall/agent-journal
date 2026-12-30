<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A record changed hands, so it stands under another owner wherever it is listed.
 */
interface RecordTransferEvent extends BusMessage {}
