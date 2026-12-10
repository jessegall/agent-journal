<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Comments domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class CommentCommand extends Command {}
