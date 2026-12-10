<?php

declare(strict_types=1);

namespace App\Bus\Results;

use App\Bus\Contracts\ChildOperation;
use App\Bus\Contracts\Command;
use App\Bus\Dtos\ChildScope;
use Closure;

/**
 * A child command bound at its declaration to its producer's scopes; running it enters them again, runs the command
 * through the full bus, under its origin's check when it has one, and leaves every scope after.
 *
 * @deprecated
 */
final readonly class ChildCommand implements ChildOperation
{
    /**
     * @param  Command<mixed>  $command
     * @param  Closure(Command<mixed>): mixed  $dispatch
     */
    public function __construct(
        public Command $command,
        private ChildScope $scope,
        private Closure $dispatch,
        private ChildCommandDeclaration $children,
    ) {}

    public function execute(): mixed
    {
        return $this->children->within($this->scope, fn (): mixed => ($this->dispatch)($this->command));
    }
}
