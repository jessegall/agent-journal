<?php

declare(strict_types=1);

namespace Domain\Comments\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a comment is refused.
 */
final class CommentRefused extends DomainRefusal {}
