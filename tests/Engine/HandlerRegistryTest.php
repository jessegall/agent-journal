<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\Exceptions\CommandNameTaken;
use App\Engine\Bus\HandlerRegistry;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\Journal;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Illuminate\Filesystem\Filesystem;
use Psr\Log\NullLogger;
use Tests\Engine\Fixtures\SameName;
use Tests\Engine\Fixtures\SameName\SameNameDomain;
use Tests\Engine\Fixtures\TestDomain;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(HandlerRegistry::class)]
final class HandlerRegistryTest extends EngineTestCase
{
    /**
     * The no core domains.
     */
    private const string NO_CORE_DOMAINS = __DIR__.'/Fixtures/NoCoreDomains';

    public function test_a_command_is_found_by_its_short_name(): void
    {
        $command = $this->registryOf(TestDomain::class)->commandNamed('FindBookCommand');

        $this->assertSame(Fixtures\FindBookCommand::class, $command->get());
    }

    public function test_two_commands_of_one_short_name_are_refused_with_both_classes(): void
    {
        $this->expectExceptionObject(CommandNameTaken::for(
            'CountShelvesCommand',
            SameName\Left\CountShelvesCommand::class,
            SameName\Right\CountShelvesCommand::class,
        ));

        $this->registryOf(SameNameDomain::class)->commandNamed('CountShelvesCommand');
    }

    /**
     * The handlers of the domains, with no core domain beside them.
     */
    private function registryOf(string ...$domains): HandlerRegistry
    {
        $reflectors = $this->app->make(ReflectorFactory::class);
        $switches = $this->app->make(SwitchedOffDomainReader::class);
        $registry = new DomainRegistry(
            array_values($domains),
            new Filesystem(),
            self::NO_CORE_DOMAINS,
            $reflectors,
            $switches,
            new NullLogger(),
        );

        return new HandlerRegistry(new Journal($registry, $this->app->make(ReflectorFactory::class)));
    }
}
