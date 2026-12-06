<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Entity;

/**
 * Belongs to the Documents domain: its commands and events. Only classes inside Domain\Documents implement it.
 */
interface DocumentEntity extends Entity {}
