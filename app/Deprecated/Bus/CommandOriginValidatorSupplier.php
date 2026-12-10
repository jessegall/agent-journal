<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Dtos\GuardedReply;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;
use App\Deprecated\Bus\CommandOriginValidator;

/**
 * Supplies the innermost submitted command's origin check to its transaction.
 *
 * @deprecated
 */
#[Scoped]
final class CommandOriginValidatorSupplier
{
    /**
     * @var list<CommandOriginValidator>
     */
    private array $active = [];

    /**
     * @param  Closure(): Option<mixed>  $dispatch
     */
    public function during(CommandOriginValidator $validation, Closure $dispatch): GuardedReply
    {
        $this->active[] = $validation;

        try {
            $value = $dispatch();

            return new GuardedReply($validation->status(), $value);
        } finally {
            array_pop($this->active);
        }
    }

    /**
     * @param  Command<mixed>  $command
     */
    public function permits(Command $command): bool
    {
        $validation = $this->active[array_key_last($this->active) ?? -1] ?? null;

        return $validation === null || $validation->permits($command);
    }
}
