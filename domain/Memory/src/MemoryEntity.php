<?php

declare(strict_types=1);

namespace Domain\Memory;

use App\Entity;

/**
 * Belongs to the Memory domain: its commands and events. Only classes inside Domain\Memory implement it.
 */
interface MemoryEntity extends Entity {}
