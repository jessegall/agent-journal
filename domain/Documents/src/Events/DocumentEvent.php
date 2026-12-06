<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\States\Contracts\Events\Event;
use Domain\Documents\DocumentEntity;

/**
 * A fact about documents and reports: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface DocumentEvent extends DocumentEntity, Event {}
