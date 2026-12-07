<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Entity;

/**
 * Belongs to the Profiles domain: its commands and events. Only classes inside App\Profiles implement it.
 */
interface ProfileEntity extends Entity {}
