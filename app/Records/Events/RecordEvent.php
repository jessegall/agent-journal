<?php

declare(strict_types=1);

namespace App\Records\Events;

use App\Records\RecordEntity;
use App\States\Contracts\Events\Event;

/**
 * Something happened to a record, its numbers or its settings.
 */
interface RecordEvent extends Event, RecordEntity {}
