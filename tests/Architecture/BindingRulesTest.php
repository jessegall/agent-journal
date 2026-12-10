<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\DomainRegistry;
use App\Processes\Contracts\ShellCommandParser as ShellCommandParserContract;
use App\Processes\ShellCommandParser;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\PublicOwner;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Validators\BindingRulesValidator;
use Tests\Architecture\Validators\NamesOutsideSitesValidator;
use Tests\Support\RefreshHookDatabase;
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
        'app/Bus/JournalCommandDispatcher.php',
        'app/Http/Middleware/Support/AuthenticateUser.php',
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
            PublicOwner::core(),
            ...array_map(PublicOwner::fromDomain(...), $this->app->make(DomainRegistry::class)->all()),
        ];

        $facts = ArchitectureTester::findingsOf(BindingRulesValidator::class);
        $violations = BindingRulesValidator::judge($facts, $owners);

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    public function test_a_bound_interface_a_wrong_target_a_foreign_contract_and_an_actor_keeping_singleton_fail(): void
    {
        $fixtures = base_path('tests/Fixtures/Bindings');
        $owners = [
            PublicOwner::core(),
            new PublicOwner('Plans', 'Tests\Fixtures\Bindings\Plans'),
            new PublicOwner('Tasks', 'Tests\Fixtures\Bindings\Tasks'),
        ];

        $validator = new BindingRulesValidator();
        $violations = BindingRulesValidator::judge(
            $validator->validate(ArchitectureTester::findingsInFolders(BindingRulesValidator::class, [$fixtures])),
            $owners,
        );

        $actual = array_map(
            fn (Violation $violation) => [basename($violation->file), $violation->line, $violation->subject],
            $violations,
        );
        $this->assertSame([
            ['PlanResolver.php', 10, 'Tests\\Fixtures\\Bindings\\Plans\\Contracts\\PlanResolver'],
            ['PlansServiceProvider.php', 18, 'Tests\\Fixtures\\Bindings\\Plans\\Contracts\\PlanResolver'],
            ['PlansServiceProvider.php', 19, 'Tests\\Fixtures\\Bindings\\Tasks\\Contracts\\TaskResolver'],
            ['PlansServiceProvider.php', 20, 'Tests\\Fixtures\\Bindings\\Plans\\Contracts\\PlanCounter'],
            ['PlanCount.php', 11, 'Tests\\Fixtures\\Bindings\\Plans\\PlanCount'],
        ], $actual);
    }

    public function test_cores_parser_is_the_shell_parser(): void
    {
        $this->assertInstanceOf(ShellCommandParser::class, $this->app->make(ShellCommandParserContract::class));
    }

    #[TimeLimit(seconds: 45, reason: 'A cold cache reads Core code, strings and docblocks for references.')]
    public function test_only_the_authentication_sites_name_the_actor_store_or_set_the_actor(): void
    {
        $outside = self::usesOutside(NamesOutsideSitesValidator::ACTOR_NAMES, self::ACTOR_SITES);

        $this->assertNoResults($outside);
    }

    public function test_only_the_composition_sites_register_assignable_types_and_actor_types(): void
    {
        $outside = self::usesOutside(
            NamesOutsideSitesValidator::ASSIGNMENT_NAMES,
            self::ASSIGNMENT_REGISTRATION_SITES,
        );

        $this->assertNoResults($outside);
    }

    /**
     * The uses of the names in files of app, bootstrap and routes other than the sites.
     *
     * @param  list<string>  $names
     * @param  list<string>  $sites
     * @return list<string>
     */
    private static function usesOutside(array $names, array $sites): array
    {
        $uses = ArchitectureTester::findingsOf(NamesOutsideSitesValidator::class);

        return NamesOutsideSitesValidator::outside($uses, $names, $sites);
    }
}
