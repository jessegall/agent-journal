<?php

declare(strict_types=1);

namespace Domain\Sequences\Events;

use App\States\Contracts\Events\Event;
use Domain\Sequences\SequenceEntity;

/**
 * A fact about sequences and their runs: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface SequenceEvent extends Event, SequenceEntity {}
