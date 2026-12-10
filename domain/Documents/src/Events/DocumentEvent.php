<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a document.
 */
interface DocumentEvent extends BusMessage {}
