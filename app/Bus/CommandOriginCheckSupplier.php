<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\Command;
use App\Bus\Dtos\GuardedReply;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * Supplies the innermost submitted command's origin check to its transaction.
 */
#[Scoped]
final class CommandOriginCheckSupplier
{
    /**
     * @var list<CommandOriginCheck>
     */
    private array $active = [];

    /**
     * @param  Closure(): Option<mixed>  $dispatch
     */
    public function during(CommandOriginCheck $check, Closure $dispatch): GuardedReply
    {
        $this->active[] = $check;

        try {
            $value = $dispatch();

            return new GuardedReply($check->status(), $value);
        } finally {
            array_pop($this->active);
        }
    }

    /**
     * @param  Command<mixed>  $command
     */
    public function permits(Command $command): bool
    {
        $check = $this->active[array_key_last($this->active) ?? -1] ?? null;

        return $check === null || $check->permits($command);
    }
}
