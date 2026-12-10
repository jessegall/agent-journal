<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\Support;

use App\Deprecated\Bus\Contracts\CommandHandler;

/**
 * The base of every Comments handler.
 *
 * @deprecated
 */
abstract readonly class CommentCommandHandler implements CommandHandler {}
