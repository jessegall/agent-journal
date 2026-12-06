<?php

declare(strict_types=1);

namespace App\Projects;

use App\Entity;

/**
 * Belongs to the Projects subject: its commands and events. Only classes inside App\Projects implement it.
 */
interface ProjectEntity extends Entity {}
