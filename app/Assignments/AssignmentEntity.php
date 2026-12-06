<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Entity;

/**
 * Belongs to the Assignments domain: its commands and events. Only classes inside App\Assignments implement it.
 */
interface AssignmentEntity extends Entity {}
