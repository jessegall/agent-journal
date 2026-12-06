<?php

declare(strict_types=1);

namespace App\Access;

use App\Entity;

/**
 * Belongs to the Access domain: its commands and events. Only classes inside App\Access implement it.
 */
interface AccessEntity extends Entity {}
