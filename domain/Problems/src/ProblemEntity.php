<?php

declare(strict_types=1);

namespace Domain\Problems;

use App\Entity;

/**
 * Belongs to the Problems domain: its commands and events. Only classes inside Domain\Problems implement it.
 */
interface ProblemEntity extends Entity {}
