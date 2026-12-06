<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Entity;

/**
 * Belongs to the Chat domain: its commands and events. Only classes inside Domain\Chat implement it.
 */
interface ChatEntity extends Entity {}
