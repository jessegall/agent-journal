<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Entity;

/**
 * Belongs to the Inboxes domain: its commands and events. Only classes inside App\Inboxes implement it.
 */
interface InboxEntity extends Entity {}
