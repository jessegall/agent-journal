<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerNull;

use App\Deprecated\Bus\Contracts\CommandHandler;

/**
 * Answers null where it should answer nothing or an option.
 */
final readonly class NullReturningHandler implements CommandHandler
{
    public function handle(object $command): mixed
    {
        return null;
    }
}
