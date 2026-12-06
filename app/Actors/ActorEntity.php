<?php

declare(strict_types=1);

namespace App\Actors;

use App\Entity;

/**
 * Belongs to the Actors domain: its commands and events. Only classes inside App\Actors implement it.
 */
interface ActorEntity extends Entity {}
