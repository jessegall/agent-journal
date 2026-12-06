<?php

declare(strict_types=1);

namespace App\Records;

use App\Entity;

/**
 * Belongs to the Records domain: its commands and events. Only classes inside App\Records implement it.
 */
interface RecordEntity extends Entity {}
