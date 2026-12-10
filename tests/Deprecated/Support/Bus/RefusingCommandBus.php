<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Bus;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\GuardedCommandBus;
use App\Deprecated\Bus\Dtos\GuardedReply;
use App\Deprecated\States\Engine\Enums\CommandOriginStatus;
use Closure;
use PhpOption\Option;
use Tests\Deprecated\Support\Exceptions\BusUsedInUnitTest;

/**
 * The bus of a unit test: it refuses every command, so a unit test proves what it tests without running one.
 */
final readonly class RefusingCommandBus implements CommandBus, GuardedCommandBus
{
    public function __construct(private string $testClass) {}

    public function run(Command $command): Option
    {
        throw BusUsedInUnitTest::by($this->testClass);
    }

    public function guardedReply(Command $command, Closure $validation): GuardedReply
    {
        throw BusUsedInUnitTest::by($this->testClass);
    }

    public function runGuarded(Command $command, Closure $validation): CommandOriginStatus
    {
        throw BusUsedInUnitTest::by($this->testClass);
    }
}
