<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Processes\Contracts\ShellCommandParser as ShellCommandParserContract;
use App\Deprecated\Processes\ShellCommandParser;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Support\BindingDefinition;
use Tests\Architecture\Support\BindingRuleValidator;
use Tests\Architecture\Support\NamespacesDeclared;
use Tests\Architecture\Support\PublicOwner;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Validators\Domains\NamesOutsideSitesValidator;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Judges the container bindings the code states: no interface names its implementation with #[Bind], a #[Bind] target
 * and a provider's binding implement what they are bound to and belong to its owner, and no singleton keeps a
 * per-request service alive. A closure binding is not judged. Each file keeps its namespace and its bindings; the
 * owners come from the running application, so the test passes them to judge().
 *
 * @extends ArchitectureValidator<array{namespace: string, definitions: list<BindingDefinition>}>
 */
final readonly class BindingRulesValidator extends ArchitectureValidator
{
    /**
     * The owner of a name no area or package of the journal holds, such as a framework's.
     */
    private const string NO_OWNER = 'no owner';

    /**
     * Values of one request that Core builds by a closure on each resolution, and the contract of the request's actor,
     * whose scoped store Core's provider binds, so they are per-request wherever the provider is not judged.
     */
    private const array PER_REQUEST_VALUES = [ActorReference::class, CurrentActor::class];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'binding-rules:2';
    }

    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/BindingRuleValidator.php'),
            base_path('tests/Architecture/Support/NamespacesDeclared.php'),
        ];
    }

    public function collect(ParsedFile $file): array
    {
        $definitions = BindingRuleValidator::definitionsIn($file);

        if ($definitions === []) {
            return [];
        }

        $namespace = new NamespacesDeclared()->collect($file)[0]['name'] ?? '';

        return [['namespace' => $namespace, 'definitions' => $definitions]];
    }

    /**
     * The bindings of every file, in the order of the files' paths.
     *
     * @return list<array{namespace: string, definitions: list<BindingDefinition>}>
     */
    public function validate(array $facts): array
    {
        ksort($facts);

        return array_merge([], ...array_values($facts));
    }

    /**
     * The faults of the bindings, judged against the owners the running application knows: Core and each domain.
     *
     * @param  list<array{namespace: string, definitions: list<BindingDefinition>}>  $facts
     * @param  list<PublicOwner>  $owners
     * @return list<Violation>
     */
    public static function judge(array $facts, array $owners): array
    {
        $violations = [];
        $definitions = [];
        $ownerOfFile = [];

        foreach ($facts as $fact) {
            $owner = self::ownerNameOfClass($fact['namespace'].'\\File', $owners);

            foreach ($fact['definitions'] as $definition) {
                array_push($violations, ...self::violationsOf($definition, $owner, $owners));
                $definitions[] = $definition;
                $ownerOfFile[$definition->file] = $owner;
            }
        }

        foreach ($definitions as $definition) {
            if ($definition->isSingleton) {
                array_push(
                    $violations,
                    ...self::capturedScopedServices($definition, $definitions, $ownerOfFile, $owners),
                );
            }
        }

        return $violations;
    }

    public function message(): string
    {
        return 'Bind an interface in its area\'s service provider, to a target of the same owner that implements it.';
    }

    /**
     * @param  list<PublicOwner>  $owners
     * @return list<Violation>
     */
    private static function violationsOf(BindingDefinition $definition, string $userOwner, array $owners): array
    {
        if ($definition->concrete === null) {
            return [];
        }

        $abstractOwner = self::ownerNameOfClass($definition->abstract, $owners);
        $concreteOwner = self::ownerNameOfClass($definition->concrete, $owners);

        if (! str_ends_with($definition->file, 'ServiceProvider.php')
            && self::exists($definition->abstract)
            && ParsedFile::reflectionOf($definition->abstract)->isInterface()) {
            return [
                $definition->violation(
                    $userOwner,
                    $abstractOwner,
                    "an interface names no implementation; its area's service provider binds it",
                ),
            ];
        }

        $implements = ParsedFile::matchesType($definition->concrete, $definition->abstract);

        if (! self::exists($definition->abstract) || ! $implements) {
            return [
                $definition->violation($userOwner, $abstractOwner, "{$definition->concrete} does not implement it"),
            ];
        }

        if ($concreteOwner !== $userOwner) {
            return [
                $definition->violation(
                    $userOwner,
                    $concreteOwner,
                    "the target {$definition->concrete} belongs to {$concreteOwner}",
                ),
            ];
        }

        // A framework's own contract, such as Fortify's LogoutResponse, is filled by the owner that uses it.
        if ($abstractOwner !== $userOwner
            && $abstractOwner !== self::NO_OWNER
            && ! ($abstractOwner === 'Core' && self::isCoreExport($definition->abstract, $owners))) {
            return [
                $definition->violation(
                    $userOwner,
                    $abstractOwner,
                    "{$abstractOwner} owns it; only Core's public contracts are filled by another owner",
                ),
            ];
        }

        return [];
    }

    /**
     * The per-request services a singleton reaches through its constructor, following #[Bind] targets.
     *
     * @param  list<BindingDefinition>  $definitions
     * @param  array<string, string>  $ownerOfFile
     * @param  list<PublicOwner>  $owners
     * @return list<Violation>
     */
    private static function capturedScopedServices(
        BindingDefinition $singleton,
        array $definitions,
        array $ownerOfFile,
        array $owners,
    ): array {
        $scopedDefinitions = array_filter($definitions, fn (BindingDefinition $definition) => $definition->isScoped);
        $scoped = [
            ...self::PER_REQUEST_VALUES,
            ...array_map(fn (BindingDefinition $definition) => $definition->abstract, array_values($scopedDefinitions)),
        ];
        $class = $singleton->concrete ?? $singleton->abstract;
        $captured = self::firstScopedDependency($class, $scoped, []);

        if ($captured === null) {
            return [];
        }

        return [
            $singleton->violation(
                $ownerOfFile[$singleton->file],
                self::ownerNameOfClass($captured, $owners),
                "the singleton {$class} keeps the per-request {$captured} beyond its request",
            ),
        ];
    }

    /**
     * @param  list<string>  $scoped
     * @param  list<string>  $visited
     */
    private static function firstScopedDependency(string $class, array $scoped, array $visited): string|null
    {
        $isWalkable = self::exists($class) && ParsedFile::reflectionOf($class)->isClass();

        if (! $isWalkable || in_array($class, $visited, true)) {
            return null;
        }

        $constructor = ParsedFile::reflectionOf($class)->constructor();
        $parameters = $constructor->map(fn ($method) => $method->parameters())->getOrElse([]);

        foreach ($parameters as $parameter) {
            $type = $parameter->type()->filter(fn ($declared) => $declared->isNamed() && ! $declared->isBuiltin());

            if ($type->isEmpty()) {
                continue;
            }

            $dependency = $type->get()->name();
            $target = self::bindTargetOf($dependency) ?? $dependency;

            if (in_array($dependency, $scoped, true)
                || in_array($target, $scoped, true)
                || self::isScopedClass($target)) {
                return $dependency;
            }

            $found = self::firstScopedDependency($target, $scoped, [...$visited, $class]);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    private static function bindTargetOf(string $name): string|null
    {
        if (! self::exists($name)) {
            return null;
        }

        return ParsedFile::reflectionOf($name)->attributes(Bind::class)->first()
            ->map(fn (Bind $bind) => $bind->concrete)
            ->getOrElse(null);
    }

    private static function isScopedClass(string $name): bool
    {
        return self::exists($name) && ParsedFile::reflectionOf($name)->hasAttribute(Scoped::class);
    }

    /**
     * @param  list<PublicOwner>  $owners
     */
    private static function isCoreExport(string $name, array $owners): bool
    {
        return array_any($owners, fn (PublicOwner $owner) => $owner->isCore() && $owner->ownsName($name));
    }

    /**
     * @param  list<PublicOwner>  $owners
     */
    private static function ownerNameOfClass(string $name, array $owners): string
    {
        return array_find($owners, fn (PublicOwner $owner) => $owner->ownsName($name))->name ?? self::NO_OWNER;
    }

    private static function exists(string $name): bool
    {
        return ParsedFile::isLoadable($name) && ! ParsedFile::reflectionOf($name)->isTrait();
    }

    // ----------[ Tests ]----------

    /**
     * The bindings the code states are sound, Core's parser comes from Processes, and only the authentication sites
     * set who acts in a request. Closures in providers are not judged.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            use RefreshHookDatabase;

            /**
             * The files that may name the actor store or set the actor: the store and its contracts, the middleware that
             * authenticate a request, the engine pass, the actor provider, the share bridge, and the consoles and
             * listeners that act as the owner or the system.
             */
            private const array ACTOR_SITES = [
                'app/Deprecated/Actors/ActorStore.php',
                'app/Deprecated/Providers/ActorsServiceProvider.php',
                'app/Deprecated/Actors/Contracts/CurrentActor.php',
                'app/Deprecated/Actors/Contracts/CurrentActorSetter.php',
                'app/Deprecated/Http/Middleware/Agents/AuthenticateAgent.php',
                'app/Deprecated/Http/Agents/AgentActorScope.php',
                'app/Deprecated/Bus/ConsoleOwner.php',
                'app/Deprecated/Bus/JournalCommandDispatcher.php',
                'app/Deprecated/Http/Middleware/Support/AuthenticateUser.php',
                'app/Deprecated/States/Engine/Engine/EnginePass.php',
                'app/Deprecated/Skills/Listeners/RefreshOnSkillsChanged.php',
                'app/Profiles/BuiltInStartProfiles.php',
            ];

            /**
             * The files that compose the application and may register assignable record types and actor types: the contract,
             * the registry, Core's composition root, its area providers, and the domain foundation.
             */
            private const array ASSIGNMENT_REGISTRATION_SITES = [
                'app/Deprecated/Assignments/Contracts/AssignmentRegistration.php',
                'app/Deprecated/Assignments/AssignmentRegistry.php',
                'app/Deprecated/Providers/AssignmentsServiceProvider.php',
                'app/Deprecated/Providers/AgentsServiceProvider.php',
                'app/Deprecated/Providers/AccessServiceProvider.php',
                'app/Deprecated/Providers/CommunicationServiceProvider.php',
                'app/Deprecated/Providers/CoreServiceProvider.php',
                'app/Deprecated/Domains/Bootstrappers/AssignableRecordsBootstrapper.php',
            ];

            public function test_a_bound_interface_a_wrong_target_a_foreign_contract_and_an_actor_keeping_singleton_fail(): void
            {
                $fixtures = base_path('tests/Deprecated/Fixtures/Bindings');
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
        };
    }
}
