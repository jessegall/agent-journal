<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerAnswerType;

use App\Bus\Contracts\CommandHandler;

/**
 * A closure inside handle returns its own value, which the handler maps to its declared result.
 */
final class ClosureReturnHandler implements CommandHandler
{
    public function handle(CardCommand $command): string
    {
        $count = (fn (): int => 3)();

        return (string) $count;
    }
}
