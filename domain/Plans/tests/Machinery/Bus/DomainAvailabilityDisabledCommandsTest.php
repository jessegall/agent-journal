<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Machinery\Bus;

use App\Bus\CommandScope;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\DomainDisabled;
use App\Bus\MiddlewareDeclaration;
use App\Domains\Contracts\DomainAvailability;
use Domain\Plans\Commands\StartPlan\StartPlanCommand;
use Domain\Plans\Commands\StartPlan\StartPlanHandler;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\TestCase;
use Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch\PrivateDispatchCommand;
use Tests\Fixtures\Modules\Notes\Middleware\RefusesAll;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused;
use Tests\Fixtures\Modules\Notes\Middleware\RefusesAll;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Support\Bus\RunsModuleCommands;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\TestId;

/**
 * A command of a domain that is not available is refused after Core's first steps and before its handler or any of
 * its middleware is built; middleware of an unavailable domain is left out of other owners' commands unbuilt.
 */
#[TestsMachinery(DomainAvailability::class)]
final class DomainAvailabilityDisabledCommandsTest extends TestCase
{
    use RunsModuleCommands;

    /**
     * None at the start: the test modules' table is made as a test sets up, and what a test writes to it is emptied
     * when it ends.
     */
    protected const array TABLES = [];

    private const string HANDLER_BUILT = 'The handler of a switched-off domain was built.';

    private const string MIDDLEWARE_BUILT = 'Middleware of a switched-off domain was built.';

    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return [
            ...DomainBoot::withRequirements(PlansDomain::class),
            ...DomainBoot::requiredBy(NotesDomain::class),
        ];
    }

    public function test_a_switched_off_domains_command_is_refused_for_everyone_without_building_its_handler(): void
    {
        $this->installCommandModules();
        $this->switchOff('Plans');
        $built = false;

        $this->app->resolving(StartPlanHandler::class, function () use (&$built): void {
            $built = true;
        });

        $this->journal->actAsUserId(TestId::of(1));
        $this->assertRefusedAsDisabled(new StartPlanCommand(TestId::of(5)));

        $this->journal->actAsAgentIds(TestId::of(2), TestId::of(20));
        $this->assertRefusedAsDisabled(new StartPlanCommand(TestId::of(5)));

        $this->assertFalse($built, self::HANDLER_BUILT);
    }

    public function test_middleware_of_a_switched_off_domain_is_left_out_unbuilt(): void
    {
        $this->installCommandModules(MiddlewareDeclaration::around(RefusesAll::class, CommandScope::all()));
        $this->switchOff('Notes');
        $built = false;

        $this->app->resolving(RefusesAll::class, function () use (&$built): void {
            $built = true;
        });

        $this->journal->actAsUserId(TestId::of(1));

        $this->app->make(CommandBus::class)->run(new PrivateDispatchCommand('red'));

        $this->assertFalse($built, self::MIDDLEWARE_BUILT);
    }

    public function test_with_every_domain_on_the_middleware_runs_as_before(): void
    {
        $this->installCommandModules(MiddlewareDeclaration::around(RefusesAll::class, CommandScope::all()));
        $this->journal->actAsUserId(TestId::of(1));

        $this->expectException(NoteRefused::class);

        $this->app->make(CommandBus::class)->run(new PrivateDispatchCommand('red'));
    }

    private function switchOff(string $owner): void
    {
        $this->app->instance(DomainAvailability::class, new class($owner) implements DomainAvailability
        {
            public function __construct(private readonly string $switchedOff) {}

            public function isEnabled(string $owner): bool
            {
                return $owner !== $this->switchedOff;
            }
        });
    }

    private function assertRefusedAsDisabled(StartPlanCommand $command): void
    {
        try {
            $this->app->make(CommandBus::class)->run($command);
            $this->fail('A command of a switched-off domain ran.');
        } catch (DomainDisabled $refused) {
            $this->assertSame(DomainDisabled::for('Plans', StartPlanCommand::class)->getMessage(), $refused->getMessage());
        }
    }
}
