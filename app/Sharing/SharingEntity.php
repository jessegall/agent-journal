<?php

declare(strict_types=1);

namespace App\Sharing;

use App\Entity;

/**
 * Belongs to the Sharing domain: its commands and events. Only classes inside App\Sharing implement it.
 */
interface SharingEntity extends Entity {}
