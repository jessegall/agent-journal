<?php

declare(strict_types=1);

namespace App\Installation;

use App\Entity;

/**
 * Belongs to the Installation domain: its commands and events. Only classes inside App\Installation implement it.
 */
interface InstallationEntity extends Entity {}
