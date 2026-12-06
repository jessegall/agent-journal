<?php

declare(strict_types=1);

namespace App\Bus;

use App\Entity;

/**
 * The base of every command group, such as ProjectCommand: a command belongs to its domain through it.
 */
interface CommandEntity extends Entity {}
