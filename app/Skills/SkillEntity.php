<?php

declare(strict_types=1);

namespace App\Skills;

use App\Entity;

/**
 * Belongs to the Skills domain: its commands and events. Only classes inside App\Skills implement it.
 */
interface SkillEntity extends Entity {}
