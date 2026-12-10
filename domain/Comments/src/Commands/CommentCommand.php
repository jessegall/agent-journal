<?php

declare(strict_types=1);

namespace Domain\Comments\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a comment.
 */
abstract readonly class CommentCommand extends Command {}
