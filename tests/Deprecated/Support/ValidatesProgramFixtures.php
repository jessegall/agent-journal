<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Agents\Contracts\HookInput;
use App\Drivers\Contracts\DriverCall;
use App\Drivers\Hooks\Dtos\HookPayload;
use App\Drivers\Hooks\GuardedCall;
use App\Support\Inputs\Data\HookIdentity;
use Tests\Deprecated\Support\ProgramFixture;
use Tests\Deprecated\Support\TestActorFactory;

/**
 * What the adapter tests of every driver share: its recorded fixture, its mapping as a data provider, and reading a
 * call's input.
 */
trait ValidatesProgramFixtures
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function mapping(): iterable
    {
        foreach (self::programFixture()->mapping() as $name => $expected) {
            yield $name => [
                $name,
                $expected,
            ];
        }
    }

    abstract protected static function fixtureFolder(): string;

    protected static function programFixture(): ProgramFixture
    {
        return ProgramFixture::load(static::fixtureFolder());
    }

    protected function payload(string $name): HookPayload
    {
        return self::programFixture()->payload($name);
    }

    protected function inputOf(DriverCall $call): HookInput
    {
        $this->assertInstanceOf(GuardedCall::class, $call);

        return $call->input;
    }

    protected function hook(): HookIdentity
    {
        return TestActorFactory::hookIdentity(1, 10, 'call-1', hash('sha256', 'the input'));
    }
}
