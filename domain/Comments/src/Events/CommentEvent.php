<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a comment.
 */
interface CommentEvent extends BusMessage {}
