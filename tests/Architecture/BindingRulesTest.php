<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Actors\ActorStore;
use App\Actors\Contracts\CurrentActorSetter;
use App\Assignments\AssignmentRegistry;
use App\Assignments\Contracts\AssignmentRegistration;
use App\Domains\DomainRegistry;
use App\Processes\Contracts\ShellCommandParser as ShellCommandParserContract;
use App\Processes\ShellCommandParser;
use App\Support\NamespaceExports;
use Tests\Architecture\Support\BindingRules;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\NamesUsedAnywhere;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ProjectRoots;
use Tests\Architecture\Support\PublicOwner;
use Tests\Architecture\Support\Violation;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\ScanCache\DomainFiles;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The bindings the code states are sound, Core's parser comes from Processes, and only the authentication sites
 * set who acts in a request. Closures in providers are not judged.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of the project.')]
final class BindingRulesTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * The files that may name the actor store or set the actor: the store and its contracts, the middleware that
     * authenticate a request, the engine pass, the actor provider, the share bridge, and the consoles and
     * listeners that act as the owner or the system.
     */
    private const array ACTOR_SITES = [
        'app/Actors/ActorStore.php',
        'app/Providers/ActorsServiceProvider.php',
        'app/Actors/Contracts/CurrentActor.php',
        'app/Actors/Contracts/CurrentActorSetter.php',
        'app/Http/Middleware/Agents/AuthenticateAgent.php',
        'app/Http/Agents/AgentActorScope.php',
        'app/Bus/ConsoleOwner.php',
        'app/Bus/JournalCommands.php',
        'app/Http/Middleware/AuthenticateUser.php',
        'app/States/Engine/Engine/EnginePass.php',
        'app/Skills/Listeners/RefreshOnSkillsChanged.php',
        'app/Profiles/BuiltInStartProfiles.php',
    ];

    /**
     * The files that compose the application and may register assignable record types and actor types: the contract,
     * the registry, Core's composition root, its area providers, and the domain foundation.
     */
    private const array ASSIGNMENT_REGISTRATION_SITES = [
        'app/Assignments/Contracts/AssignmentRegistration.php',
        'app/Assignments/AssignmentRegistry.php',
        'app/Providers/AssignmentsServiceProvider.php',
        'app/Providers/AgentsServiceProvider.php',
        'app/Providers/AccessServiceProvider.php',
        'app/Providers/CommunicationServiceProvider.php',
        'app/Providers/CoreServiceProvider.php',
        'app/Domains/Bootstrappers/AssignableRecordsBootstrapper.php',
    ];

    public function test_every_stated_binding_of_the_app_is_sound(): void
    {
        $owners = [
            PublicOwner::core(NamespaceExports::everythingIn('App')),
            ...array_map(PublicOwner::fromDomain(...), $this->app->make(DomainRegistry::class)->all()),
        ];

        $violations = new BindingRules(
            $owners,
            DomainFiles::in([app_path(), ...DomainFiles::domainCode()]),
        )->violations();

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    public function test_a_bound_interface_a_wrong_target_a_foreign_contract_and_an_actor_keeping_singleton_fail(): void
    {
        $fixtures = base_path('tests/Fixtures/Bindings');
        $owners = [
            PublicOwner::core(NamespaceExports::everythingIn('App')),
            new PublicOwner('Plans', 'Tests\Fixtures\Bindings\Plans', NamespaceExports::make()->build()),
            new PublicOwner('Tasks', 'Tests\Fixtures\Bindings\Tasks', NamespaceExports::make()->build()),
        ];

        $violations = new BindingRules($owners, DomainFiles::in([$fixtures]))->violations();

        $this->assertSame([
            ['PlanResolver.php', 10, 'Tests\\Fixtures\\Bindings\\Plans\\Contracts\\PlanResolver'],
            ['PlansServiceProvider.php', 18, 'Tests\\Fixtures\\Bindings\\Plans\\Contracts\\PlanResolver'],
            ['PlansServiceProvider.php', 19, 'Tests\\Fixtures\\Bindings\\Tasks\\Contracts\\TaskResolver'],
            ['PlansServiceProvider.php', 20, 'Tests\\Fixtures\\Bindings\\Plans\\Contracts\\PlanCounter'],
            ['PlanCounts.php', 11, 'Tests\\Fixtures\\Bindings\\Plans\\PlanCounts'],
        ], array_map(
            fn (Violation $violation) => [basename($violation->file), $violation->line, $violation->subject],
            $violations,
        ));
    }

    public function test_cores_parser_is_the_shell_parser(): void
    {
        $this->assertInstanceOf(ShellCommandParser::class, $this->app->make(ShellCommandParserContract::class));
    }

    #[TimeLimit(seconds: 45, reason: 'A cold cache reads Core code, strings and docblocks for references.')]
    public function test_only_the_authentication_sites_name_the_actor_store_or_set_the_actor(): void
    {
        $roots = ProjectRoots::fromComposer(base_path('composer.json'));
        $uses = NamesUsedAnywhere::usesIn(DomainFiles::in([app_path(), base_path('bootstrap'), base_path('routes')]), $roots);
        $sites = array_map(base_path(...), self::ACTOR_SITES);

        $outside = array_filter($uses, fn (NameUse $use) => in_array(
            ltrim($use->name, '\\'),
            [CurrentActorSetter::class, ActorStore::class],
            true,
        )
            && ! in_array($use->file, $sites, true));

        $this->assertNoResults(
            array_values(array_map(fn (NameUse $use) => "{$use->file}:{$use->line} {$use->name}", $outside)),
        );
    }

    public function test_only_the_composition_sites_register_assignable_types_and_actor_types(): void
    {
        $roots = ProjectRoots::fromComposer(base_path('composer.json'));
        $uses = NamesUsedAnywhere::usesIn(DomainFiles::in([app_path(), base_path('bootstrap'), base_path('routes')]), $roots);
        $sites = array_map(base_path(...), self::ASSIGNMENT_REGISTRATION_SITES);

        $outside = array_filter($uses, fn (NameUse $use) => in_array(
            ltrim($use->name, '\\'),
            [AssignmentRegistration::class, AssignmentRegistry::class],
            true,
        )
            && ! in_array($use->file, $sites, true));

        $this->assertNoResults(
            array_values(array_map(fn (NameUse $use) => "{$use->file}:{$use->line} {$use->name}", $outside)),
        );
    }
}
