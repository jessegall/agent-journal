<?php

declare(strict_types=1);

namespace Domain\Sequences;

use App\Entity;

/**
 * Belongs to the Sequences domain: its commands and events. Only classes inside Domain\Sequences implement it.
 */
interface SequenceEntity extends Entity {}
