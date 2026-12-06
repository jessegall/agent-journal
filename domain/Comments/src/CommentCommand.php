<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Comments domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class CommentCommand extends Command implements CommandEntity, CommentEntity {}
