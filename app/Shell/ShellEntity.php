<?php

declare(strict_types=1);

namespace App\Shell;

use App\Entity;

/**
 * Belongs to the Shell domain: its commands and events. Only classes inside App\Shell implement it.
 */
interface ShellEntity extends Entity {}
