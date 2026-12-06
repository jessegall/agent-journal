<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Entity;

/**
 * Belongs to the Comments domain: its commands and events. Only classes inside Domain\Comments implement it.
 */
interface CommentEntity extends Entity {}
