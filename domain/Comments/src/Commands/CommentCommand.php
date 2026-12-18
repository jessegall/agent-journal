<?php

declare(strict_types=1);

namespace Domain\Comments\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a comment.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class CommentCommand extends Command {}
